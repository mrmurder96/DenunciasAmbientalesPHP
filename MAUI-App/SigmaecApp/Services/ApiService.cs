using System.Net.Http.Headers;
using System.Text;
using Newtonsoft.Json;
using SigmaecApp.Models;

namespace SigmaecApp.Services
{
    /// <summary>
    /// Servicio base para comunicación con la API SIGMAEC
    /// </summary>
    public class ApiService
    {
        private readonly HttpClient _httpClient;
        private readonly ISecureStorageService _secureStorage;
        private readonly IConnectivityService _connectivity;
        private string? _authToken;

        public ApiService(
            HttpClient httpClient, 
            ISecureStorageService secureStorage,
            IConnectivityService connectivity)
        {
            _httpClient = httpClient;
            _secureStorage = secureStorage;
            _connectivity = connectivity;
            
            ConfigureHttpClient();
        }

        #region Configuration

        private void ConfigureHttpClient()
        {
            _httpClient.BaseAddress = new Uri(ApiConfig.BaseUrl);
            _httpClient.Timeout = ApiConfig.DefaultTimeout;

            // Headers por defecto
            foreach (var header in ApiConfig.DefaultHeaders)
            {
                _httpClient.DefaultRequestHeaders.TryAddWithoutValidation(header.Key, header.Value);
            }
        }

        /// <summary>
        /// Establece el token de autenticación para peticiones protegidas
        /// </summary>
        public async Task SetAuthTokenAsync(string token)
        {
            _authToken = token;
            _httpClient.DefaultRequestHeaders.Authorization = 
                new AuthenticationHeaderValue("Bearer", token);
            
            await _secureStorage.SetAsync("auth_token", token);
        }

        /// <summary>
        /// Carga el token de autenticación desde storage seguro
        /// </summary>
        public async Task LoadAuthTokenAsync()
        {
            var token = await _secureStorage.GetAsync("auth_token");
            if (!string.IsNullOrEmpty(token))
            {
                _authToken = token;
                _httpClient.DefaultRequestHeaders.Authorization = 
                    new AuthenticationHeaderValue("Bearer", token);
            }
        }

        /// <summary>
        /// Limpia el token de autenticación
        /// </summary>
        public async Task ClearAuthTokenAsync()
        {
            _authToken = null;
            _httpClient.DefaultRequestHeaders.Authorization = null;
            await _secureStorage.RemoveAsync("auth_token");
        }

        #endregion

        #region HTTP Methods

        /// <summary>
        /// Realiza una petición GET
        /// </summary>
        public async Task<ApiResponse<T>> GetAsync<T>(string endpoint)
        {
            return await ExecuteRequestAsync<T>(async () =>
            {
                var response = await _httpClient.GetAsync(endpoint);
                return await ProcessResponseAsync<T>(response);
            });
        }

        /// <summary>
        /// Realiza una petición POST con datos JSON
        /// </summary>
        public async Task<ApiResponse<T>> PostJsonAsync<T>(string endpoint, object data)
        {
            return await ExecuteRequestAsync<T>(async () =>
            {
                var json = JsonConvert.SerializeObject(data, GetJsonSettings());
                var content = new StringContent(json, Encoding.UTF8, "application/json");
                
                var response = await _httpClient.PostAsync(endpoint, content);
                return await ProcessResponseAsync<T>(response);
            });
        }

        /// <summary>
        /// Realiza una petición POST con multipart/form-data
        /// </summary>
        public async Task<ApiResponse<T>> PostMultipartAsync<T>(string endpoint, MultipartFormDataContent content)
        {
            return await ExecuteRequestAsync<T>(async () =>
            {
                // Usar timeout extendido para uploads
                using var cts = new CancellationTokenSource(ApiConfig.UploadTimeout);
                
                var response = await _httpClient.PostAsync(endpoint, content, cts.Token);
                return await ProcessResponseAsync<T>(response);
            });
        }

        /// <summary>
        /// Realiza una petición PUT
        /// </summary>
        public async Task<ApiResponse<T>> PutJsonAsync<T>(string endpoint, object data)
        {
            return await ExecuteRequestAsync<T>(async () =>
            {
                var json = JsonConvert.SerializeObject(data, GetJsonSettings());
                var content = new StringContent(json, Encoding.UTF8, "application/json");
                
                var response = await _httpClient.PutAsync(endpoint, content);
                return await ProcessResponseAsync<T>(response);
            });
        }

        /// <summary>
        /// Realiza una petición DELETE
        /// </summary>
        public async Task<ApiResponse<T>> DeleteAsync<T>(string endpoint)
        {
            return await ExecuteRequestAsync<T>(async () =>
            {
                var response = await _httpClient.DeleteAsync(endpoint);
                return await ProcessResponseAsync<T>(response);
            });
        }

        #endregion

        #region Helper Methods

        /// <summary>
        /// Ejecuta una petición con manejo de errores común
        /// </summary>
        private async Task<ApiResponse<T>> ExecuteRequestAsync<T>(Func<Task<ApiResponse<T>>> requestFunc)
        {
            try
            {
                // Verificar conectividad
                if (!await _connectivity.IsConnectedAsync())
                {
                    return CreateErrorResponse<T>(ApiConfig.ErrorMessages.NetworkError);
                }

                return await requestFunc();
            }
            catch (HttpRequestException ex)
            {
                return CreateErrorResponse<T>($"{ApiConfig.ErrorMessages.NetworkError} {ex.Message}");
            }
            catch (TaskCanceledException ex) when (ex.InnerException is TimeoutException)
            {
                return CreateErrorResponse<T>("Tiempo de espera agotado. Inténtelo nuevamente.");
            }
            catch (TaskCanceledException)
            {
                return CreateErrorResponse<T>("Operación cancelada por el usuario.");
            }
            catch (Exception ex)
            {
                return CreateErrorResponse<T>($"Error inesperado: {ex.Message}");
            }
        }

        /// <summary>
        /// Procesa la respuesta HTTP y convierte a ApiResponse
        /// </summary>
        private async Task<ApiResponse<T>> ProcessResponseAsync<T>(HttpResponseMessage response)
        {
            var content = await response.Content.ReadAsStringAsync();

            // Si la respuesta no es exitosa, intentar extraer el mensaje de error
            if (!response.IsSuccessStatusCode)
            {
                return await HandleErrorResponseAsync<T>(response, content);
            }

            try
            {
                var apiResponse = JsonConvert.DeserializeObject<ApiResponse<T>>(content, GetJsonSettings());
                
                if (apiResponse != null)
                {
                    return apiResponse;
                }

                // Si no se puede deserializar como ApiResponse, intentar deserializar solo los datos
                var data = JsonConvert.DeserializeObject<T>(content, GetJsonSettings());
                return new ApiResponse<T>
                {
                    Success = true,
                    Message = "Operación exitosa",
                    Data = data
                };
            }
            catch (JsonException ex)
            {
                return CreateErrorResponse<T>($"Error al procesar la respuesta del servidor: {ex.Message}");
            }
        }

        /// <summary>
        /// Maneja respuestas de error HTTP
        /// </summary>
        private async Task<ApiResponse<T>> HandleErrorResponseAsync<T>(HttpResponseMessage response, string content)
        {
            var statusCode = (int)response.StatusCode;
            
            // Intentar extraer mensaje de error de la respuesta
            string errorMessage = GetErrorMessageFromStatusCode(statusCode);
            
            try
            {
                var errorResponse = JsonConvert.DeserializeObject<ApiResponse<object>>(content, GetJsonSettings());
                if (errorResponse != null && !string.IsNullOrEmpty(errorResponse.Message))
                {
                    errorMessage = errorResponse.Message;
                }
            }
            catch
            {
                // Si no se puede parsear la respuesta de error, usar el mensaje por defecto
            }

            // Manejar casos especiales
            if (statusCode == ApiConfig.StatusCodes.ErrorUnauthorized)
            {
                await ClearAuthTokenAsync();
                // Aquí podrías disparar un evento para redirigir al login
            }

            return CreateErrorResponse<T>(errorMessage);
        }

        /// <summary>
        /// Obtiene un mensaje de error basado en el código de estado HTTP
        /// </summary>
        private static string GetErrorMessageFromStatusCode(int statusCode)
        {
            return statusCode switch
            {
                ApiConfig.StatusCodes.ErrorBadRequest => ApiConfig.ErrorMessages.ValidationError,
                ApiConfig.StatusCodes.ErrorUnauthorized => ApiConfig.ErrorMessages.UnauthorizedError,
                ApiConfig.StatusCodes.ErrorForbidden => "No tiene permisos para realizar esta acción.",
                ApiConfig.StatusCodes.ErrorNotFound => ApiConfig.ErrorMessages.NotFoundError,
                ApiConfig.StatusCodes.ErrorMethodNotAllowed => "Método no permitido.",
                ApiConfig.StatusCodes.ErrorFileTooBig => ApiConfig.ErrorMessages.FileTooBigError,
                ApiConfig.StatusCodes.ErrorValidation => ApiConfig.ErrorMessages.ValidationError,
                ApiConfig.StatusCodes.ErrorServer => ApiConfig.ErrorMessages.ServerError,
                _ => $"Error del servidor (Código: {statusCode})"
            };
        }

        /// <summary>
        /// Crea una respuesta de error
        /// </summary>
        private static ApiResponse<T> CreateErrorResponse<T>(string message)
        {
            return new ApiResponse<T>
            {
                Success = false,
                Message = message,
                Errors = new List<string> { message }
            };
        }

        /// <summary>
        /// Configuración JSON para serialización/deserialización
        /// </summary>
        private static JsonSerializerSettings GetJsonSettings()
        {
            return new JsonSerializerSettings
            {
                NullValueHandling = NullValueHandling.Ignore,
                DateTimeZoneHandling = DateTimeZoneHandling.Local,
                DateFormatString = "yyyy-MM-dd HH:mm:ss"
            };
        }

        #endregion

        #region Validation

        /// <summary>
        /// Valida archivos antes de subirlos
        /// </summary>
        public static (bool IsValid, List<string> Errors) ValidateMediaFiles(List<MediaFile> images, MediaFile? video)
        {
            var errors = new List<string>();

            // Validar imágenes
            if (images.Count > ApiConfig.MaxImagesPerDenuncia)
            {
                errors.Add($"Máximo {ApiConfig.MaxImagesPerDenuncia} imágenes permitidas");
            }

            foreach (var image in images)
            {
                if (!ApiConfig.IsValidImageFile(image.FileName, image.FileSize))
                {
                    errors.Add($"Imagen '{image.FileName}' no es válida (formato o tamaño)");
                }
            }

            // Validar video
            if (video != null && !ApiConfig.IsValidVideoFile(video.FileName, video.FileSize))
            {
                errors.Add($"Video '{video.FileName}' no es válido (formato o tamaño)");
            }

            return (errors.Count == 0, errors);
        }

        #endregion

        #region Disposal

        public void Dispose()
        {
            _httpClient?.Dispose();
        }

        #endregion
    }

    #region Interfaces

    /// <summary>
    /// Interfaz para almacenamiento seguro
    /// </summary>
    public interface ISecureStorageService
    {
        Task<string?> GetAsync(string key);
        Task SetAsync(string key, string value);
        Task RemoveAsync(string key);
        Task ClearAllAsync();
    }

    /// <summary>
    /// Interfaz para verificación de conectividad
    /// </summary>
    public interface IConnectivityService
    {
        Task<bool> IsConnectedAsync();
        bool IsConnected { get; }
        event EventHandler<bool> ConnectivityChanged;
    }

    #endregion
}
