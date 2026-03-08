using Newtonsoft.Json;
using System.ComponentModel.DataAnnotations;

namespace SigmaecApp.Models
{
    /// <summary>
    /// Modelo para categorías y subcategorías
    /// </summary>
    public class Categoria
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("nombre")]
        public string Nombre { get; set; } = string.Empty;

        [JsonProperty("subcategorias")]
        public List<Subcategoria> Subcategorias { get; set; } = new List<Subcategoria>();

        public string IconoCategoria => Nombre?.ToLower() switch
        {
            "ambiental" => "🌿",
            "corrupción" => "⚖️",
            "corrupcion" => "⚖️",
            "social" => "👥",
            "infraestructura" => "🏗️",
            _ => "📋"
        };

        public string ColorCategoria => Nombre?.ToLower() switch
        {
            "ambiental" => "#4CAF50",
            "corrupción" => "#F44336",
            "corrupcion" => "#F44336",
            "social" => "#2196F3",
            "infraestructura" => "#FF9800",
            _ => "#757575"
        };
    }

    /// <summary>
    /// Modelo para subcategorías
    /// </summary>
    public class Subcategoria
    {
        [JsonProperty("id")]
        public int Id { get; set; }

        [JsonProperty("nombre")]
        public string Nombre { get; set; } = string.Empty;

        [JsonProperty("idCategoria")]
        public int? IdCategoria { get; set; }

        public string IconoSubcategoria => Nombre?.ToLower() switch
        {
            "contaminación del agua" => "💧",
            "contaminacion del agua" => "💧",
            "deforestación" => "🌳",
            "deforestacion" => "🌳",
            "contaminación del aire" => "🌫️",
            "contaminacion del aire" => "🌫️",
            "soborno" => "💰",
            "malversación de fondos" => "💸",
            "malversacion de fondos" => "💸",
            "ruido excesivo" => "🔊",
            "residuos sólidos" => "🗑️",
            "residuos solidos" => "🗑️",
            _ => "📝"
        };
    }

    /// <summary>
    /// Modelo para consulta de categorías (respuesta de API)
    /// </summary>
    public class CategoriasResponse
    {
        public List<Categoria> Categorias { get; set; } = new List<Categoria>();
    }

    /// <summary>
    /// Item seleccionable para pickers
    /// </summary>
    public class PickerItem
    {
        public int Id { get; set; }
        public string Nombre { get; set; } = string.Empty;
        public string? Descripcion { get; set; }
        public string? Icono { get; set; }
        public string? Color { get; set; }

        public override string ToString() => Nombre;

        public static implicit operator PickerItem(Categoria categoria)
        {
            return new PickerItem
            {
                Id = categoria.Id,
                Nombre = categoria.Nombre,
                Icono = categoria.IconoCategoria,
                Color = categoria.ColorCategoria
            };
        }

        public static implicit operator PickerItem(Subcategoria subcategoria)
        {
            return new PickerItem
            {
                Id = subcategoria.Id,
                Nombre = subcategoria.Nombre,
                Icono = subcategoria.IconoSubcategoria
            };
        }
    }
}
