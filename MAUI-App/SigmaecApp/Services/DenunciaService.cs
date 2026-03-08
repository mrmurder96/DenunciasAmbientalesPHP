using SigmaecApp.Models;

namespace SigmaecApp.Services
{
    /// <summary>
    /// Servicio específi        /// <summary>
        /// Obtiene el detalle completo de una denuncia específica
        /// </summary>
        public async Task<ApiResponse<DenunciaConsulta>> ObtenerDetalleDenunciaAsync(int idDenuncia)
        {
            var endpoint = $"{ApiConfig.Endpoints.GetDenunciaById}?id={idDenuncia}";
            return await _apiService.GetAsync<DenunciaConsulta>(endpoint);
        }operaciones de denuncias
    /// </summary>
    public class DenunciaService
    {
        private readonly ApiService _apiService;

        public DenunciaService(ApiService apiService)
        {
            _apiService = apiService;
        }

        #region Public Operations

        /// <summary>
        /// Registra una nueva denuncia con multimedia
        /// </summary>
        public async Task<ApiResponse<DenunciaRegistrada>> RegistrarDenunciaAsync(NuevaDenuncia denuncia)
        {
            try
            {
                // Validar archivos multimedia
                var validationResult = ApiService.ValidateMediaFiles(denuncia.ImageFiles, denuncia.VideoFile);
                if (!validationResult.IsValid)
                {
                    return new ApiResponse<DenunciaRegistrada>
                    {
                        Success = false,
                        Message = "Archivos no válidos",
                        Errors = validationResult.Errors
                    };
                }

                // Crear content multipart
                using var content = await CreateMultipartContentAsync(denuncia);

                // Enviar petición
                return await _apiService.PostMultipartAsync<DenunciaRegistrada>(
                    ApiConfig.Endpoints.RegisterDenuncia, content);
            }
            catch (Exception ex)
            {
                return new ApiResponse<DenunciaRegistrada>
                {
                    Success = false,
                    Message = $"Error al registrar denuncia: {ex.Message}"
                };
            }
        }

        /// <summary>
        /// Consulta una denuncia por código de seguimiento
        /// </summary>
        public async Task<ApiResponse<DenunciaConsulta>> ConsultarDenunciaAsync(string codigoSeguimiento)
        {
            if (string.IsNullOrEmpty(codigoSeguimiento))
            {
                return new ApiResponse<DenunciaConsulta>
                {
                    Success = false,
                    Message = "El código de seguimiento es obligatorio"
                };
            }

            var endpoint = $"{ApiConfig.Endpoints.ConsultDenuncia}?codigo={Uri.EscapeDataString(codigoSeguimiento)}";
            return await _apiService.GetAsync<DenunciaConsulta>(endpoint);
        }

        /// <summary>
        /// Obtiene las categorías y subcategorías disponibles
        /// </summary>
        public async Task<ApiResponse<List<Categoria>>> ObtenerCategoriasAsync()
        {
            return await _apiService.GetAsync<List<Categoria>>(ApiConfig.Endpoints.GetCategorias);
        }

        #endregion

        #region Protected Operations (Require Authentication)

        /// <summary>
        /// Obtiene las denuncias asignadas al usuario autenticado
        /// </summary>
        public async Task<ApiResponse<List<Denuncia>>> ObtenerDenunciasAsignadasAsync(
            int page = 1, int limit = 10, string? search = null, string? estado = null)
        {
            var queryParams = new List<string>
            {
                $"page={page}",
                $"limit={Math.Min(limit, 50)}" // Máximo 50 por página
            };

            if (!string.IsNullOrEmpty(search))
                queryParams.Add($"search={Uri.EscapeDataString(search)}");

            if (!string.IsNullOrEmpty(estado))
                queryParams.Add($"estado={Uri.EscapeDataString(estado)}");

            var endpoint = $"{ApiConfig.Endpoints.GetDenuncias}?{string.Join("&", queryParams)}";
            return await _apiService.GetAsync<List<Denuncia>>(endpoint);
        }

        /// <summary>
        /// Obtiene los detalles completos de una denuncia específica
        /// </summary>
        public async Task<ApiResponse<DenunciaConsulta>> ObtenerDetalleDenunciaAsync(int idDenuncia)
        {
            var endpoint = string.Format(ApiConfig.Endpoints.GetDenunciaById, idDenuncia);
            return await _apiService.GetAsync<DenunciaConsulta>(endpoint);
        }

        /// <summary>
        /// Agrega un seguimiento a una denuncia
        /// </summary>
        public async Task<ApiResponse<object>> AgregarSeguimientoAsync(
            int idDenuncia, string comentario, string nuevoEstado)
        {
            if (string.IsNullOrEmpty(comentario))
            {
                return new ApiResponse<object>
                {
                    Success = false,
                    Message = "El comentario es obligatorio"
                };
            }

            var data = new
            {
                idDenuncia,
                comentario,
                nuevoEstado
            };

            return await _apiService.PostJsonAsync<object>(ApiConfig.Endpoints.UpdateSeguimiento, data);
        }

        /// <summary>
        /// Sube evidencias a una denuncia existente
        /// </summary>
        public async Task<ApiResponse<object>> SubirEvidenciasAsync(int idDenuncia, List<MediaFile> evidencias)
        {
            try
            {
                if (!evidencias.Any())
                {
                    return new ApiResponse<object>
                    {
                        Success = false,
                        Message = "Debe seleccionar al menos una evidencia"
                    };
                }

                // Validar archivos
                var validationResult = ValidateEvidenceFiles(evidencias);
                if (!validationResult.IsValid)
                {
                    return new ApiResponse<object>
                    {
                        Success = false,
                        Message = "Archivos no válidos",
                        Errors = validationResult.Errors
                    };
                }

                // Crear content multipart
                using var content = new MultipartFormDataContent();
                
                // Agregar ID de denuncia
                content.Add(new StringContent(idDenuncia.ToString()), "idDenuncia");
                
                // Agregar comentario si se proporciona
                if (!string.IsNullOrEmpty(comentario))
                {
                    content.Add(new StringContent(comentario), "comentario");
                }

                foreach (var evidencia in evidencias)
                {
                    if (evidencia.FileData != null)
                    {
                        var fileContent = new ByteArrayContent(evidencia.FileData);
                        fileContent.Headers.ContentType = 
                            new System.Net.Http.Headers.MediaTypeHeaderValue(evidencia.ContentType);
                        
                        content.Add(fileContent, "evidencias[]", evidencia.FileName);
                    }
                }

                return await _apiService.PostMultipartAsync<object>(ApiConfig.Endpoints.UploadEvidencias, content);
            }
            catch (Exception ex)
            {
                return new ApiResponse<object>
                {
                    Success = false,
                    Message = $"Error al subir evidencias: {ex.Message}"
                };
            }
        }

        #endregion

        #region Helper Methods

        /// <summary>
        /// Crea el contenido multipart para registro de denuncia
        /// </summary>
        private async Task<MultipartFormDataContent> CreateMultipartContentAsync(NuevaDenuncia denuncia)
        {
            var content = new MultipartFormDataContent();

            // Agregar campos de texto
            content.Add(new StringContent(denuncia.Titulo), "titulo");
            content.Add(new StringContent(denuncia.Descripcion), "descripcion");
            content.Add(new StringContent(denuncia.IdSubcategoria.ToString()), "idSubcategoria");

            if (denuncia.Latitud.HasValue)
                content.Add(new StringContent(denuncia.Latitud.Value.ToString("F6")), "latitud");

            if (denuncia.Longitud.HasValue)
                content.Add(new StringContent(denuncia.Longitud.Value.ToString("F6")), "longitud");

            if (!string.IsNullOrEmpty(denuncia.LugarDescripcion))
                content.Add(new StringContent(denuncia.LugarDescripcion), "lugarDescripcion");

            // Agregar denunciante como JSON
            var denuncianteJson = Newtonsoft.Json.JsonConvert.SerializeObject(denuncia.Denunciante);
            content.Add(new StringContent(denuncianteJson), "denunciante");

            // Agregar imágenes
            foreach (var image in denuncia.ImageFiles)
            {
                if (image.FileData != null)
                {
                    var imageContent = new ByteArrayContent(image.FileData);
                    imageContent.Headers.ContentType = 
                        new System.Net.Http.Headers.MediaTypeHeaderValue(image.ContentType);
                    
                    content.Add(imageContent, "imageInput[]", image.FileName);
                }
            }

            // Agregar video
            if (denuncia.VideoFile?.FileData != null)
            {
                var videoContent = new ByteArrayContent(denuncia.VideoFile.FileData);
                videoContent.Headers.ContentType = 
                    new System.Net.Http.Headers.MediaTypeHeaderValue(denuncia.VideoFile.ContentType);
                
                content.Add(videoContent, "videoInput", denuncia.VideoFile.FileName);
            }

            return content;
        }

        /// <summary>
        /// Valida archivos de evidencias
        /// </summary>
        private static (bool IsValid, List<string> Errors) ValidateEvidenceFiles(List<MediaFile> evidencias)
        {
            var errors = new List<string>();

            foreach (var evidencia in evidencias)
            {
                if (evidencia.Type == MediaType.Image)
                {
                    if (!ApiConfig.IsValidImageFile(evidencia.FileName, evidencia.FileSize))
                    {
                        errors.Add($"Imagen '{evidencia.FileName}' no es válida");
                    }
                }
                else if (evidencia.Type == MediaType.Video)
                {
                    if (!ApiConfig.IsValidVideoFile(evidencia.FileName, evidencia.FileSize))
                    {
                        errors.Add($"Video '{evidencia.FileName}' no es válido");
                    }
                }
            }

            return (errors.Count == 0, errors);
        }

        #endregion

        #region Utility Methods

        /// <summary>
        /// Convierte una ubicación en coordenadas a dirección legible
        /// </summary>
        public async Task<string?> ObtenerDireccionAsync(double latitud, double longitud)
        {
            try
            {
                // Implementar geocoding reverso usando el servicio preferido
                // Por ejemplo, usando la API de Google Maps, OpenStreetMap, etc.
                
                // Placeholder - implementar según el servicio de geocoding disponible
                return $"Lat: {latitud:F6}, Lng: {longitud:F6}";
            }
            catch
            {
                return null;
            }
        }

        /// <summary>
        /// Obtiene estadísticas de denuncias
        /// </summary>
        public async Task<Dictionary<string, int>> ObtenerEstadisticasAsync()
        {
            try
            {
                // Implementar llamada a endpoint de estadísticas si existe
                var response = await _apiService.GetAsync<Dictionary<string, int>>("/estadisticas");
                
                return response.Success ? response.Data ?? new Dictionary<string, int>() : new Dictionary<string, int>();
            }
            catch
            {
                return new Dictionary<string, int>();
            }
        }

        #endregion
    }
}
