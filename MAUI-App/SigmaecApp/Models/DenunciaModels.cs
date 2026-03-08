using Newtonsoft.Json;
using System.ComponentModel.DataAnnotations;

namespace SigmaecApp.Models
{
    /// <summary>
    /// Modelo para la respuesta estándar de la API SIGMAEC
    /// </summary>
    /// <typeparam name="T">Tipo de datos contenidos en la respuesta</typeparam>
    public class ApiResponse<T>
    {
        [JsonProperty("success")]
        public bool Success { get; set; }

        [JsonProperty("message")]
        public string Message { get; set; } = string.Empty;

        [JsonProperty("data")]
        public T? Data { get; set; }

        [JsonProperty("pagination")]
        public PaginationInfo? Pagination { get; set; }

        [JsonProperty("timestamp")]
        public string Timestamp { get; set; } = string.Empty;

        [JsonProperty("errors")]
        public List<string>? Errors { get; set; }
    }

    /// <summary>
    /// Información de paginación para respuestas de lista
    /// </summary>
    public class PaginationInfo
    {
        [JsonProperty("total")]
        public int Total { get; set; }

        [JsonProperty("page")]
        public int Page { get; set; }

        [JsonProperty("limit")]
        public int Limit { get; set; }

        [JsonProperty("total_pages")]
        public int TotalPages { get; set; }

        [JsonProperty("currentPage")]
        public int CurrentPage { get; set; }

        [JsonProperty("totalPages")]
        public int TotalPagesAlt { get; set; }

        [JsonProperty("totalItems")]
        public int TotalItems { get; set; }

        [JsonProperty("itemsPerPage")]
        public int ItemsPerPage { get; set; }
    }

    /// <summary>
    /// Modelo para datos del denunciante
    /// </summary>
    public class Denunciante
    {
        [JsonProperty("nombreCompleto")]
        [Required(ErrorMessage = "El nombre completo es obligatorio")]
        [StringLength(100, MinimumLength = 3, ErrorMessage = "El nombre debe tener entre 3 y 100 caracteres")]
        public string NombreCompleto { get; set; } = string.Empty;

        [JsonProperty("cedula")]
        [Required(ErrorMessage = "La cédula es obligatoria")]
        [RegularExpression(@"^\d{10}$", ErrorMessage = "La cédula debe tener exactamente 10 dígitos")]
        public string Cedula { get; set; } = string.Empty;

        [JsonProperty("correo")]
        [EmailAddress(ErrorMessage = "El formato del correo electrónico no es válido")]
        public string? Correo { get; set; }

        [JsonProperty("numeroCelular")]
        [Required(ErrorMessage = "El número de celular es obligatorio")]
        [RegularExpression(@"^\d{10}$", ErrorMessage = "El número de celular debe tener exactamente 10 dígitos")]
        public string NumeroCelular { get; set; } = string.Empty;

        [JsonProperty("direccion")]
        [StringLength(200, ErrorMessage = "La dirección no puede exceder 200 caracteres")]
        public string? Direccion { get; set; }

        // Propiedades adicionales para mostrar en la app
        [JsonProperty("nombre")]
        public string? Nombre { get; set; }

        [JsonProperty("telefono")]
        public string? Telefono { get; set; }
    }

    /// <summary>
    /// Modelo para registro de nueva denuncia
    /// </summary>
    public class NuevaDenuncia
    {
        [JsonProperty("titulo")]
        [Required(ErrorMessage = "El título es obligatorio")]
        [StringLength(200, MinimumLength = 5, ErrorMessage = "El título debe tener entre 5 y 200 caracteres")]
        public string Titulo { get; set; } = string.Empty;

        [JsonProperty("descripcion")]
        [Required(ErrorMessage = "La descripción es obligatoria")]
        [StringLength(2000, MinimumLength = 10, ErrorMessage = "La descripción debe tener entre 10 y 2000 caracteres")]
        public string Descripcion { get; set; } = string.Empty;

        [JsonProperty("idSubcategoria")]
        [Required(ErrorMessage = "Debe seleccionar una subcategoría")]
        [Range(1, int.MaxValue, ErrorMessage = "Debe seleccionar una subcategoría válida")]
        public int IdSubcategoria { get; set; }

        [JsonProperty("latitud")]
        public double? Latitud { get; set; }

        [JsonProperty("longitud")]
        public double? Longitud { get; set; }

        [JsonProperty("lugarDescripcion")]
        [StringLength(500, ErrorMessage = "La descripción del lugar no puede exceder 500 caracteres")]
        public string? LugarDescripcion { get; set; }

        [JsonProperty("denunciante")]
        [Required(ErrorMessage = "Los datos del denunciante son obligatorios")]
        public Denunciante Denunciante { get; set; } = new Denunciante();

        // Propiedades para archivos multimedia (no se serializan a JSON)
        [JsonIgnore]
        public List<MediaFile> ImageFiles { get; set; } = new List<MediaFile>();

        [JsonIgnore]
        public MediaFile? VideoFile { get; set; }
    }

    /// <summary>
    /// Información de ubicación
    /// </summary>
    public class Ubicacion
    {
        [JsonProperty("descripcion")]
        public string Descripcion { get; set; } = string.Empty;

        [JsonProperty("latitud")]
        public string? Latitud { get; set; }

        [JsonProperty("longitud")]
        public string? Longitud { get; set; }

        // Propiedades calculadas
        public double LatitudDouble => double.TryParse(Latitud, out var lat) ? lat : 0.0;
        public double LongitudDouble => double.TryParse(Longitud, out var lng) ? lng : 0.0;
    }

    /// <summary>
    /// Modelo para respuesta de registro de denuncia
    /// </summary>
    public class DenunciaRegistrada
    {
        [JsonProperty("idDenuncia")]
        public int IdDenuncia { get; set; }

        [JsonProperty("codigoSeguimiento")]
        public string CodigoSeguimiento { get; set; } = string.Empty;

        [JsonProperty("evidencias")]
        public EvidenciasResultado? Evidencias { get; set; }
    }

    /// <summary>
    /// Resultado del procesamiento de evidencias
    /// </summary>
    public class EvidenciasResultado
    {
        [JsonProperty("guardadas")]
        public int Guardadas { get; set; }

        [JsonProperty("errores")]
        public List<string> Errores { get; set; } = new List<string>();
    }

    /// <summary>
    /// Modelo para consulta de denuncia
    /// </summary>
    public class DenunciaConsulta
    {
        [JsonProperty("denuncia")]
        public Denuncia Denuncia { get; set; } = new Denuncia();

        [JsonProperty("seguimientos")]
        public List<SeguimientoDenuncia> Seguimientos { get; set; } = new List<SeguimientoDenuncia>();

        [JsonProperty("evidencias")]
        public List<Evidencia> Evidencias { get; set; } = new List<Evidencia>();
    }

    /// <summary>
    /// Modelo principal de denuncia
    /// </summary>
    public class Denuncia
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("idDenuncia")]
        public int IdDenuncia { get; set; }

        [JsonProperty("codigo")]
        public string Codigo { get; set; } = string.Empty;

        [JsonProperty("codigoSeguimiento")]
        public string CodigoSeguimiento { get; set; } = string.Empty;

        [JsonProperty("titulo")]
        public string Titulo { get; set; } = string.Empty;

        [JsonProperty("descripcion")]
        public string Descripcion { get; set; } = string.Empty;

        [JsonProperty("fechaPresentacion")]
        public string FechaPresentacion { get; set; } = string.Empty;

        [JsonProperty("fechaCreacion")]
        public string FechaCreacion { get; set; } = string.Empty;

        [JsonProperty("estado")]
        public string Estado { get; set; } = string.Empty;

        [JsonProperty("ubicacion")]
        public Ubicacion? Ubicacion { get; set; }

        [JsonProperty("lugar")]
        public string? Lugar { get; set; }

        [JsonProperty("categoria")]
        public string? Categoria { get; set; }

        [JsonProperty("subcategoria")]
        public string? Subcategoria { get; set; }

        [JsonProperty("denunciante")]
        public Denunciante? Denunciante { get; set; }

        [JsonProperty("responsable")]
        public ResponsableAsignado? Responsable { get; set; }

        // Propiedades calculadas
        public DateTime FechaPresentacionDate
        {
            get
            {
                if (DateTime.TryParse(FechaPresentacion, out var fecha))
                    return fecha;
                return DateTime.MinValue;
            }
        }

        public DateTime FechaCreacionDate
        {
            get
            {
                if (DateTime.TryParse(FechaCreacion, out var fecha))
                    return fecha;
                return DateTime.MinValue;
            }
        }

        public string EstadoColor => Estado?.ToLower() switch
        {
            "pendiente" => "#FF9800",
            "en proceso" => "#2196F3",
            "en_proceso" => "#2196F3",
            "resuelto" => "#4CAF50",
            "cerrado" => "#757575",
            _ => "#757575"
        };

        public string EstadoIcon => Estado?.ToLower() switch
        {
            "pendiente" => "⏳",
            "en proceso" => "🔄",
            "en_proceso" => "🔄",
            "resuelto" => "✅",
            "cerrado" => "🔒",
            _ => "❓"
        };
    }

    /// <summary>
    /// Responsable asignado a la denuncia
    /// </summary>
    public class ResponsableAsignado
    {
        [JsonProperty("nombres")]
        public string Nombres { get; set; } = string.Empty;

        [JsonProperty("apellidos")]
        public string Apellidos { get; set; } = string.Empty;

        [JsonProperty("entidad")]
        public string Entidad { get; set; } = string.Empty;

        [JsonProperty("correo")]
        public string Correo { get; set; } = string.Empty;

        public string NombreCompleto => $"{Nombres} {Apellidos}".Trim();
    }

    /// <summary>
    /// Seguimiento de denuncia
    /// </summary>
    public class SeguimientoDenuncia
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("comentario")]
        public string Comentario { get; set; } = string.Empty;

        [JsonProperty("observaciones")]
        public string Observaciones { get; set; } = string.Empty;

        [JsonProperty("fecha")]
        public string Fecha { get; set; } = string.Empty;

        [JsonProperty("estado")]
        public string Estado { get; set; } = string.Empty;

        [JsonProperty("responsable")]
        public ResponsableAsignado? Responsable { get; set; }

        public DateTime FechaDate
        {
            get
            {
                if (DateTime.TryParse(Fecha, out var fecha))
                    return fecha;
                return DateTime.MinValue;
            }
        }
    }

    /// <summary>
    /// Evidencia multimedia
    /// </summary>
    public class Evidencia
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("tipo")]
        public string Tipo { get; set; } = string.Empty;

        [JsonProperty("url")]
        public string Url { get; set; } = string.Empty;

        [JsonProperty("nombre")]
        public string? Nombre { get; set; }

        [JsonProperty("fecha")]
        public string Fecha { get; set; } = string.Empty;

        public DateTime FechaDate
        {
            get
            {
                if (DateTime.TryParse(Fecha, out var fecha))
                    return fecha;
                return DateTime.MinValue;
            }
        }

        public bool EsImagen => Tipo?.ToLower() == "imagen";
        public bool EsVideo => Tipo?.ToLower() == "video";
        public bool EsDocumento => Tipo?.ToLower() == "documento";

        public string IconoTipo => Tipo?.ToLower() switch
        {
            "imagen" => "🖼️",
            "video" => "🎥",
            "documento" => "📄",
            _ => "📎"
        };
    }

    /// <summary>
    /// Archivo multimedia para upload
    /// </summary>
    public class MediaFile
    {
        public string FilePath { get; set; } = string.Empty;
        public string FileName { get; set; } = string.Empty;
        public string ContentType { get; set; } = string.Empty;
        public byte[]? FileData { get; set; }
        public long FileSize { get; set; }
        public MediaType Type { get; set; }

        // Para mostrar previews
        public string? ThumbnailPath { get; set; }
        public TimeSpan? Duration { get; set; } // Para videos

        public bool IsValid => !string.IsNullOrEmpty(FilePath) && FileData != null;

        public string SizeFormatted
        {
            get
            {
                if (FileSize < 1024) return $"{FileSize} B";
                if (FileSize < 1024 * 1024) return $"{FileSize / 1024:F1} KB";
                return $"{FileSize / (1024 * 1024):F1} MB";
            }
        }
    }

    /// <summary>
    /// Tipo de archivo multimedia
    /// </summary>
    public enum MediaType
    {
        Image,
        Video,
        Document
    }
}
