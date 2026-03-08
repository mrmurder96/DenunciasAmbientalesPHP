namespace SigmaecApp.Services
{
    /// <summary>
    /// Configuración de la API SIGMAEC
    /// </summary>
    public static class ApiConfig
    {
        // URL base de la API (cambiar según ambiente)
        public const string BaseUrl = "http://localhost:8080/Integrador/api/v1";
        
        // URL para imágenes y videos
        public const string MediaBaseUrl = "http://localhost:8080/Integrador/public/IMG/evidencias/";
        
        // Timeouts
        public static readonly TimeSpan DefaultTimeout = TimeSpan.FromSeconds(30);
        public static readonly TimeSpan UploadTimeout = TimeSpan.FromMinutes(5);
        
        // Límites de archivos
        public const int MaxImageSizeMB = 5;
        public const int MaxVideoSizeMB = 50;
        public const int MaxImagesPerDenuncia = 3;
        
        // Formatos permitidos
        public static readonly string[] AllowedImageFormats = { ".jpg", ".jpeg", ".png", ".gif" };
        public static readonly string[] AllowedVideoFormats = { ".mp4", ".avi", ".mov" };
        
        // Content Types
        public static readonly Dictionary<string, string> ContentTypes = new()
        {
            { ".jpg", "image/jpeg" },
            { ".jpeg", "image/jpeg" },
            { ".png", "image/png" },
            { ".gif", "image/gif" },
            { ".mp4", "video/mp4" },
            { ".avi", "video/avi" },
            { ".mov", "video/mov" }
        };

        // Headers comunes
        public static readonly Dictionary<string, string> DefaultHeaders = new()
        {
            { "User-Agent", "SigmaecApp/1.0" },
            { "Accept", "application/json" },
            { "Accept-Language", "es-ES,es;q=0.9" }
        };

        // Configuración para diferentes ambientes
        public static class Environments
        {
            public const string Development = "http://localhost:8080/Integrador/api/v1";
            public const string Staging = "https://staging.sigmaec.gob.ec/api/v1";
            public const string Production = "https://api.sigmaec.gob.ec/v1";
        }

        // Endpoints específicos
        public static class Endpoints
        {
            // Públicos
            public const string RegisterDenuncia = "/public/denuncia";
            public const string ConsultDenuncia = "/public/consulta-denuncia";
            public const string GetCategorias = "/public/categorias";
            
            // Autenticación
            public const string Login = "/auth/login";
            public const string Logout = "/auth/logout";
            public const string Profile = "/auth/profile";
            
            // Protegidos
            public const string GetDenuncias = "/denuncias/index";
            public const string GetDenunciaById = "/denuncias/show";
            public const string UpdateSeguimiento = "/denuncias/seguimiento";
            public const string UploadEvidencias = "/denuncias/evidencias";
        }

        // Códigos de estado personalizados
        public static class StatusCodes
        {
            public const int SuccessGeneral = 200;
            public const int SuccessCreated = 201;
            public const int SuccessRequiresAction = 202;
            public const int ErrorBadRequest = 400;
            public const int ErrorUnauthorized = 401;
            public const int ErrorForbidden = 403;
            public const int ErrorNotFound = 404;
            public const int ErrorMethodNotAllowed = 405;
            public const int ErrorFileTooBig = 413;
            public const int ErrorValidation = 422;
            public const int ErrorServer = 500;
        }

        // Mensajes de error comunes
        public static class ErrorMessages
        {
            public const string NetworkError = "Error de conexión. Verifique su conexión a internet.";
            public const string ServerError = "Error en el servidor. Inténtelo más tarde.";
            public const string UnauthorizedError = "Sesión expirada. Debe iniciar sesión nuevamente.";
            public const string ValidationError = "Los datos enviados no son válidos.";
            public const string NotFoundError = "El recurso solicitado no fue encontrado.";
            public const string FileTooBigError = "El archivo es muy grande. Verifique los límites de tamaño.";
            public const string UnsupportedFileError = "Formato de archivo no soportado.";
        }

        /// <summary>
        /// Obtiene la URL completa para un endpoint
        /// </summary>
        public static string GetFullUrl(string endpoint)
        {
            return $"{BaseUrl.TrimEnd('/')}/{endpoint.TrimStart('/')}";
        }

        /// <summary>
        /// Obtiene la URL completa para un archivo multimedia
        /// </summary>
        public static string GetMediaUrl(string fileName)
        {
            return $"{MediaBaseUrl.TrimEnd('/')}/{fileName}";
        }

        /// <summary>
        /// Valida si un archivo es una imagen válida
        /// </summary>
        public static bool IsValidImageFile(string fileName, long fileSize)
        {
            var extension = Path.GetExtension(fileName).ToLower();
            return AllowedImageFormats.Contains(extension) && 
                   fileSize <= MaxImageSizeMB * 1024 * 1024;
        }

        /// <summary>
        /// Valida si un archivo es un video válido
        /// </summary>
        public static bool IsValidVideoFile(string fileName, long fileSize)
        {
            var extension = Path.GetExtension(fileName).ToLower();
            return AllowedVideoFormats.Contains(extension) && 
                   fileSize <= MaxVideoSizeMB * 1024 * 1024;
        }

        /// <summary>
        /// Obtiene el Content-Type para una extensión de archivo
        /// </summary>
        public static string GetContentType(string fileName)
        {
            var extension = Path.GetExtension(fileName).ToLower();
            return ContentTypes.TryGetValue(extension, out var contentType) 
                ? contentType 
                : "application/octet-stream";
        }

        /// <summary>
        /// Formatea el tamaño de archivo en bytes a string legible
        /// </summary>
        public static string FormatFileSize(long bytes)
        {
            string[] sizes = { "B", "KB", "MB", "GB" };
            double len = bytes;
            int order = 0;
            while (len >= 1024 && order < sizes.Length - 1)
            {
                order++;
                len = len / 1024;
            }
            return $"{len:0.##} {sizes[order]}";
        }

        /// <summary>
        /// Obtiene el ambiente actual basado en la URL base
        /// </summary>
        public static string GetCurrentEnvironment()
        {
            return BaseUrl switch
            {
                var url when url.Contains("localhost") => "Development",
                var url when url.Contains("staging") => "Staging",
                var url when url.Contains("api.sigmaec") => "Production",
                _ => "Unknown"
            };
        }
    }
}
