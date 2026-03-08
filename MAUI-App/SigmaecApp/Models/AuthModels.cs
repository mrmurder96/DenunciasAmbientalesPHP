using Newtonsoft.Json;
using System.ComponentModel.DataAnnotations;

namespace SigmaecApp.Models
{
    /// <summary>
    /// Modelo para login de usuario
    /// </summary>
    public class LoginRequest
    {
        [JsonProperty("usuario")]
        [Required(ErrorMessage = "El nombre de usuario es obligatorio")]
        public string Usuario { get; set; } = string.Empty;

        [JsonProperty("contrasena")]
        [Required(ErrorMessage = "La contraseña es obligatoria")]
        public string Contrasena { get; set; } = string.Empty;
    }

    /// <summary>
    /// Respuesta de autenticación exitosa
    /// </summary>
    public class AuthResponse
    {
        [JsonProperty("token")]
        public string Token { get; set; } = string.Empty;

        [JsonProperty("user")]
        public Usuario? User { get; set; }

        [JsonProperty("usuario")]
        public Usuario? Usuario { get; set; }

        [JsonProperty("expiresIn")]
        public int? ExpiresIn { get; set; }

        // Propiedad unificada para obtener el usuario
        public Usuario? UserInfo => User ?? Usuario;
    }

    /// <summary>
    /// Modelo de usuario autenticado
    /// </summary>
    public class Usuario
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("idUsuario")]
        public int IdUsuario { get; set; }

        [JsonProperty("username")]
        public string? Username { get; set; }

        [JsonProperty("nombreUsuario")]
        public string? NombreUsuario { get; set; }

        [JsonProperty("fullName")]
        public string? FullName { get; set; }

        [JsonProperty("nombres")]
        public string? Nombres { get; set; }

        [JsonProperty("apellidos")]
        public string? Apellidos { get; set; }

        [JsonProperty("email")]
        public string? Email { get; set; }

        [JsonProperty("correo")]
        public string? Correo { get; set; }

        [JsonProperty("role")]
        public string? Role { get; set; }

        [JsonProperty("rol")]
        public string? Rol { get; set; }

        [JsonProperty("institution")]
        public string? Institution { get; set; }

        [JsonProperty("entidad")]
        public string? Entidad { get; set; }

        [JsonProperty("estado")]
        public string? Estado { get; set; }

        // Propiedades unificadas
        public int UserId => Id != 0 ? Id : IdUsuario;
        public string UserName => Username ?? NombreUsuario ?? string.Empty;
        public string DisplayName => FullName ?? $"{Nombres} {Apellidos}".Trim() ?? UserName;
        public string EmailAddress => Email ?? Correo ?? string.Empty;
        public string UserRole => Role ?? Rol ?? string.Empty;
        public string InstitutionName => Institution ?? Entidad ?? string.Empty;

        public bool IsAdmin => UserRole?.ToLower().Contains("admin") == true;
        public bool IsAgency => UserRole?.ToLower().Contains("entidad") == true || 
                                UserRole?.ToLower().Contains("agency") == true;
        public bool IsActive => Estado?.ToLower() == "activo" || Estado?.ToLower() == "active";

        public string RoleIcon => UserRole?.ToLower() switch
        {
            var role when role.Contains("admin") => "👑",
            var role when role.Contains("entidad") || role.Contains("agency") => "🏛️",
            var role when role.Contains("supervisor") => "👨‍💼",
            _ => "👤"
        };

        public string RoleColor => UserRole?.ToLower() switch
        {
            var role when role.Contains("admin") => "#F44336",
            var role when role.Contains("entidad") || role.Contains("agency") => "#2196F3",
            var role when role.Contains("supervisor") => "#FF9800",
            _ => "#757575"
        };
    }

    /// <summary>
    /// Información de perfil de usuario
    /// </summary>
    public class UserProfile
    {
        [JsonProperty("usuario")]
        public Usuario Usuario { get; set; } = new Usuario();

        [JsonProperty("configuraciones")]
        public UserSettings? Configuraciones { get; set; }

        [JsonProperty("estadisticas")]
        public UserStats? Estadisticas { get; set; }

        [JsonProperty("permisos")]
        public List<string>? Permisos { get; set; }
    }

    /// <summary>
    /// Configuraciones de usuario
    /// </summary>
    public class UserSettings
    {
        [JsonProperty("notificaciones")]
        public bool Notificaciones { get; set; } = true;

        [JsonProperty("sonido")]
        public bool Sonido { get; set; } = true;

        [JsonProperty("vibracion")]
        public bool Vibracion { get; set; } = true;

        [JsonProperty("ubicacion")]
        public bool Ubicacion { get; set; } = true;

        [JsonProperty("tema")]
        public string Tema { get; set; } = "claro";

        [JsonProperty("idioma")]
        public string Idioma { get; set; } = "es";
    }

    /// <summary>
    /// Estadísticas de usuario
    /// </summary>
    public class UserStats
    {
        [JsonProperty("denunciasAsignadas")]
        public int DenunciasAsignadas { get; set; }

        [JsonProperty("denunciasPendientes")]
        public int DenunciasPendientes { get; set; }

        [JsonProperty("denunciasResueltas")]
        public int DenunciasResueltas { get; set; }

        [JsonProperty("tiempoPromedioResolucion")]
        public double TiempoPromedioResolucion { get; set; }

        [JsonProperty("puntuacionCalidad")]
        public double PuntuacionCalidad { get; set; }

        public string TiempoPromedioFormatted
        {
            get
            {
                var timeSpan = TimeSpan.FromDays(TiempoPromedioResolucion);
                if (timeSpan.TotalDays >= 1)
                    return $"{timeSpan.Days} días";
                if (timeSpan.TotalHours >= 1)
                    return $"{timeSpan.Hours} horas";
                return $"{timeSpan.Minutes} minutos";
            }
        }

        public string PuntuacionFormatted => $"{PuntuacionCalidad:F1}/5.0";
    }

    /// <summary>
    /// Modelo para actualización de perfil
    /// </summary>
    public class UpdateProfileRequest
    {
        [JsonProperty("nombres")]
        public string? Nombres { get; set; }

        [JsonProperty("apellidos")]
        public string? Apellidos { get; set; }

        [JsonProperty("correo")]
        [EmailAddress(ErrorMessage = "El formato del correo electrónico no es válido")]
        public string? Correo { get; set; }

        [JsonProperty("telefono")]
        public string? Telefono { get; set; }

        [JsonProperty("configuraciones")]
        public UserSettings? Configuraciones { get; set; }
    }

    /// <summary>
    /// Modelo para cambio de contraseña
    /// </summary>
    public class ChangePasswordRequest
    {
        [JsonProperty("contrasenaActual")]
        [Required(ErrorMessage = "La contraseña actual es obligatoria")]
        public string ContrasenaActual { get; set; } = string.Empty;

        [JsonProperty("contrasenaNueva")]
        [Required(ErrorMessage = "La nueva contraseña es obligatoria")]
        [StringLength(100, MinimumLength = 8, ErrorMessage = "La contraseña debe tener al menos 8 caracteres")]
        public string ContrasenaNueva { get; set; } = string.Empty;

        [JsonProperty("confirmacionContrasena")]
        [Required(ErrorMessage = "La confirmación de contraseña es obligatoria")]
        [Compare(nameof(ContrasenaNueva), ErrorMessage = "Las contraseñas no coinciden")]
        public string ConfirmacionContrasena { get; set; } = string.Empty;
    }

    /// <summary>
    /// Información de sesión activa
    /// </summary>
    public class SessionInfo
    {
        public string Token { get; set; } = string.Empty;
        public Usuario Usuario { get; set; } = new Usuario();
        public DateTime LoginTime { get; set; }
        public DateTime? LastActivity { get; set; }
        public bool IsExpired => ExpiresAt.HasValue && DateTime.Now > ExpiresAt.Value;
        public DateTime? ExpiresAt { get; set; }

        public TimeSpan? TimeUntilExpiry => ExpiresAt.HasValue ? ExpiresAt.Value - DateTime.Now : null;
        
        public string SessionDuration
        {
            get
            {
                var duration = (LastActivity ?? DateTime.Now) - LoginTime;
                if (duration.TotalDays >= 1)
                    return $"{duration.Days} días";
                if (duration.TotalHours >= 1)
                    return $"{duration.Hours} horas";
                return $"{duration.Minutes} minutos";
            }
        }
    }
}
