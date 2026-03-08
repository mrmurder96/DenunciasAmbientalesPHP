using SigmaecApp.Models;

namespace SigmaecApp.Services
{
    /// <summary>
    /// Servicio para autenticación y gestión de sesiones
    /// </summary>
    public class AuthService
    {
        private readonly ApiService _apiService;
        private readonly ISecureStorageService _secureStorage;
        private SessionInfo? _currentSession;

        public AuthService(ApiService apiService, ISecureStorageService secureStorage)
        {
            _apiService = apiService;
            _secureStorage = secureStorage;
        }

        #region Events

        /// <summary>
        /// Evento que se dispara cuando el estado de autenticación cambia
        /// </summary>
        public event EventHandler<bool>? AuthenticationStateChanged;

        /// <summary>
        /// Evento que se dispara cuando la sesión expira
        /// </summary>
        public event EventHandler? SessionExpired;

        #endregion

        #region Properties

        /// <summary>
        /// Indica si el usuario está actualmente autenticado
        /// </summary>
        public bool IsAuthenticated => _currentSession != null && !_currentSession.IsExpired;

        /// <summary>
        /// Usuario actual autenticado
        /// </summary>
        public Usuario? CurrentUser => _currentSession?.Usuario;

        /// <summary>
        /// Información de la sesión actual
        /// </summary>
        public SessionInfo? CurrentSession => _currentSession;

        #endregion

        #region Authentication Methods

        /// <summary>
        /// Inicia sesión con usuario y contraseña
        /// </summary>
        public async Task<ApiResponse<AuthResponse>> LoginAsync(string usuario, string contrasena)
        {
            try
            {
                if (string.IsNullOrEmpty(usuario) || string.IsNullOrEmpty(contrasena))
                {
                    return new ApiResponse<AuthResponse>
                    {
                        Success = false,
                        Message = "Usuario y contraseña son obligatorios"
                    };
                }

                var loginRequest = new LoginRequest
                {
                    Usuario = usuario,
                    Contrasena = contrasena
                };

                var response = await _apiService.PostJsonAsync<AuthResponse>(
                    ApiConfig.Endpoints.Login, loginRequest);

                if (response.Success && response.Data != null)
                {
                    await SetAuthenticationAsync(response.Data);
                }

                return response;
            }
            catch (Exception ex)
            {
                return new ApiResponse<AuthResponse>
                {
                    Success = false,
                    Message = $"Error al iniciar sesión: {ex.Message}"
                };
            }
        }

        /// <summary>
        /// Cierra la sesión actual
        /// </summary>
        public async Task<ApiResponse<object>> LogoutAsync()
        {
            try
            {
                // Intentar notificar al servidor del logout
                var response = await _apiService.PostJsonAsync<object>(
                    ApiConfig.Endpoints.Logout, new { });

                // Limpiar datos locales independientemente de la respuesta del servidor
                await ClearAuthenticationAsync();

                return response.Success ? response : new ApiResponse<object>
                {
                    Success = true,
                    Message = "Sesión cerrada correctamente"
                };
            }
            catch (Exception ex)
            {
                // Limpiar datos locales incluso si hay error en el servidor
                await ClearAuthenticationAsync();
                
                return new ApiResponse<object>
                {
                    Success = true, // Consideramos exitoso porque la sesión se limpió localmente
                    Message = "Sesión cerrada localmente"
                };
            }
        }

        /// <summary>
        /// Obtiene el perfil del usuario autenticado
        /// </summary>
        public async Task<ApiResponse<UserProfile>> GetProfileAsync()
        {
            if (!IsAuthenticated)
            {
                return new ApiResponse<UserProfile>
                {
                    Success = false,
                    Message = "Usuario no autenticado"
                };
            }

            return await _apiService.GetAsync<UserProfile>(ApiConfig.Endpoints.Profile);
        }

        /// <summary>
        /// Actualiza el perfil del usuario
        /// </summary>
        public async Task<ApiResponse<object>> UpdateProfileAsync(UpdateProfileRequest updateRequest)
        {
            if (!IsAuthenticated)
            {
                return new ApiResponse<object>
                {
                    Success = false,
                    Message = "Usuario no autenticado"
                };
            }

            return await _apiService.PutJsonAsync<object>("/auth/profile", updateRequest);
        }

        /// <summary>
        /// Cambia la contraseña del usuario
        /// </summary>
        public async Task<ApiResponse<object>> ChangePasswordAsync(ChangePasswordRequest changeRequest)
        {
            if (!IsAuthenticated)
            {
                return new ApiResponse<object>
                {
                    Success = false,
                    Message = "Usuario no autenticado"
                };
            }

            return await _apiService.PutJsonAsync<object>("/auth/change-password", changeRequest);
        }

        #endregion

        #region Session Management

        /// <summary>
        /// Intenta restaurar una sesión guardada
        /// </summary>
        public async Task<bool> TryRestoreSessionAsync()
        {
            try
            {
                var token = await _secureStorage.GetAsync("auth_token");
                var userJson = await _secureStorage.GetAsync("current_user");
                var loginTimeString = await _secureStorage.GetAsync("login_time");

                if (string.IsNullOrEmpty(token) || string.IsNullOrEmpty(userJson))
                {
                    return false;
                }

                var user = Newtonsoft.Json.JsonConvert.DeserializeObject<Usuario>(userJson);
                var loginTime = DateTime.TryParse(loginTimeString, out var lt) ? lt : DateTime.Now;

                if (user == null)
                {
                    return false;
                }

                // Establecer la sesión
                _currentSession = new SessionInfo
                {
                    Token = token,
                    Usuario = user,
                    LoginTime = loginTime,
                    LastActivity = DateTime.Now
                };

                // Configurar el token en el API service
                await _apiService.SetAuthTokenAsync(token);

                // Verificar que el token sigue siendo válido
                var profileResponse = await GetProfileAsync();
                if (!profileResponse.Success)
                {
                    await ClearAuthenticationAsync();
                    return false;
                }

                AuthenticationStateChanged?.Invoke(this, true);
                return true;
            }
            catch
            {
                await ClearAuthenticationAsync();
                return false;
            }
        }

        /// <summary>
        /// Actualiza la última actividad de la sesión
        /// </summary>
        public void UpdateLastActivity()
        {
            if (_currentSession != null)
            {
                _currentSession.LastActivity = DateTime.Now;
            }
        }

        /// <summary>
        /// Verifica si la sesión ha expirado
        /// </summary>
        public bool IsSessionExpired()
        {
            if (_currentSession == null)
                return true;

            if (_currentSession.IsExpired)
            {
                SessionExpired?.Invoke(this, EventArgs.Empty);
                return true;
            }

            return false;
        }

        #endregion

        #region Private Methods

        /// <summary>
        /// Establece la autenticación después de un login exitoso
        /// </summary>
        private async Task SetAuthenticationAsync(AuthResponse authResponse)
        {
            var user = authResponse.UserInfo;
            if (user == null || string.IsNullOrEmpty(authResponse.Token))
            {
                throw new InvalidOperationException("Respuesta de autenticación inválida");
            }

            // Crear sesión
            _currentSession = new SessionInfo
            {
                Token = authResponse.Token,
                Usuario = user,
                LoginTime = DateTime.Now,
                LastActivity = DateTime.Now,
                ExpiresAt = authResponse.ExpiresIn.HasValue 
                    ? DateTime.Now.AddSeconds(authResponse.ExpiresIn.Value)
                    : null
            };

            // Guardar en storage seguro
            await _secureStorage.SetAsync("auth_token", authResponse.Token);
            await _secureStorage.SetAsync("current_user", 
                Newtonsoft.Json.JsonConvert.SerializeObject(user));
            await _secureStorage.SetAsync("login_time", DateTime.Now.ToString("O"));

            // Configurar API service
            await _apiService.SetAuthTokenAsync(authResponse.Token);

            // Notificar cambio de estado
            AuthenticationStateChanged?.Invoke(this, true);
        }

        /// <summary>
        /// Limpia toda la información de autenticación
        /// </summary>
        private async Task ClearAuthenticationAsync()
        {
            _currentSession = null;

            // Limpiar storage
            await _secureStorage.RemoveAsync("auth_token");
            await _secureStorage.RemoveAsync("current_user");
            await _secureStorage.RemoveAsync("login_time");

            // Limpiar API service
            await _apiService.ClearAuthTokenAsync();

            // Notificar cambio de estado
            AuthenticationStateChanged?.Invoke(this, false);
        }

        #endregion

        #region Utility Methods

        /// <summary>
        /// Verifica si el usuario tiene un rol específico
        /// </summary>
        public bool HasRole(string role)
        {
            return CurrentUser?.UserRole?.ToLower().Contains(role.ToLower()) == true;
        }

        /// <summary>
        /// Verifica si el usuario es administrador
        /// </summary>
        public bool IsAdmin()
        {
            return CurrentUser?.IsAdmin == true;
        }

        /// <summary>
        /// Verifica si el usuario es de una agencia
        /// </summary>
        public bool IsAgency()
        {
            return CurrentUser?.IsAgency == true;
        }

        /// <summary>
        /// Obtiene el tiempo restante de la sesión
        /// </summary>
        public TimeSpan? GetSessionTimeRemaining()
        {
            return _currentSession?.TimeUntilExpiry;
        }

        /// <summary>
        /// Formatea la información de la sesión para mostrar
        /// </summary>
        public string GetSessionInfo()
        {
            if (_currentSession == null)
                return "No hay sesión activa";

            return $"Usuario: {CurrentUser?.DisplayName}\n" +
                   $"Rol: {CurrentUser?.UserRole}\n" +
                   $"Sesión activa: {_currentSession.SessionDuration}\n" +
                   $"Última actividad: {_currentSession.LastActivity:HH:mm:ss}";
        }

        #endregion
    }
}
