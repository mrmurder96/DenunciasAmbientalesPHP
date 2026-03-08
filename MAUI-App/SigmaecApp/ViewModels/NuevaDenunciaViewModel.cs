using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using System.Collections.ObjectModel;
using System.ComponentModel.DataAnnotations;
using SigmaecApp.Models;
using SigmaecApp.Services;

namespace SigmaecApp.ViewModels
{
    /// <summary>
    /// ViewModel para el registro de nuevas denuncias
    /// </summary>
    public partial class NuevaDenunciaViewModel : BaseViewModel, IValidatableObject
    {
        #region Fields

        [ObservableProperty]
        [NotifyDataErrorInfo]
        [Required(ErrorMessage = "El título es obligatorio")]
        [StringLength(200, MinimumLength = 5, ErrorMessage = "El título debe tener entre 5 y 200 caracteres")]
        private string _titulo = string.Empty;

        [ObservableProperty]
        [NotifyDataErrorInfo]
        [Required(ErrorMessage = "La descripción es obligatoria")]
        [StringLength(2000, MinimumLength = 10, ErrorMessage = "La descripción debe tener entre 10 y 2000 caracteres")]
        private string _descripcion = string.Empty;

        [ObservableProperty]
        private string _lugarDescripcion = string.Empty;

        [ObservableProperty]
        private double? _latitud;

        [ObservableProperty]
        private double? _longitud;

        [ObservableProperty]
        private bool _isLocationEnabled = true;

        [ObservableProperty]
        private string _direccionActual = "Obteniendo ubicación...";

        // Categorías
        [ObservableProperty]
        private ObservableCollection<Categoria> _categorias = new();

        [ObservableProperty]
        private ObservableCollection<Subcategoria> _subcategorias = new();

        [ObservableProperty]
        private Categoria? _categoriaSeleccionada;

        [ObservableProperty]
        private Subcategoria? _subcategoriaSeleccionada;

        // Multimedia
        [ObservableProperty]
        private ObservableCollection<MediaFile> _imagenesSeleccionadas = new();

        [ObservableProperty]
        private MediaFile? _videoSeleccionado;

        [ObservableProperty]
        private bool _canAddMoreImages = true;

        // Denunciante
        [ObservableProperty]
        [NotifyDataErrorInfo]
        [Required(ErrorMessage = "El nombre completo es obligatorio")]
        [StringLength(100, MinimumLength = 3, ErrorMessage = "El nombre debe tener entre 3 y 100 caracteres")]
        private string _nombreCompleto = string.Empty;

        [ObservableProperty]
        [NotifyDataErrorInfo]
        [Required(ErrorMessage = "La cédula es obligatoria")]
        [RegularExpression(@"^\d{10}$", ErrorMessage = "La cédula debe tener exactamente 10 dígitos")]
        private string _cedula = string.Empty;

        [ObservableProperty]
        [EmailAddress(ErrorMessage = "El formato del correo electrónico no es válido")]
        private string _correo = string.Empty;

        [ObservableProperty]
        [NotifyDataErrorInfo]
        [Required(ErrorMessage = "El número de celular es obligatorio")]
        [RegularExpression(@"^\d{10}$", ErrorMessage = "El número de celular debe tener exactamente 10 dígitos")]
        private string _numeroCelular = string.Empty;

        [ObservableProperty]
        private string _direccion = string.Empty;

        [ObservableProperty]
        private bool _canSubmit;

        [ObservableProperty]
        private string _codigoSeguimiento = string.Empty;

        [ObservableProperty]
        private bool _showSuccessMessage;

        #endregion

        #region Services

        private readonly ILocationService _locationService;
        private readonly IMediaService _mediaService;
        private readonly IPermissionsService _permissionsService;

        #endregion

        #region Constructor

        public NuevaDenunciaViewModel(
            AuthService authService,
            DenunciaService denunciaService,
            IConnectivityService connectivityService,
            ILocationService locationService,
            IMediaService mediaService,
            IPermissionsService permissionsService)
            : base(authService, denunciaService, connectivityService)
        {
            _locationService = locationService;
            _mediaService = mediaService;
            _permissionsService = permissionsService;

            Title = "Nueva Denuncia";
            
            // Configurar observadores de cambios
            PropertyChanged += OnPropertyChanged;
            
            // Cargar datos iniciales
            _ = Task.Run(InitializeAsync);
        }

        #endregion

        #region Initialization

        private async Task InitializeAsync()
        {
            await CargarCategoriasAsync();
            await ObtenerUbicacionAsync();
        }

        #endregion

        #region Commands

        [RelayCommand]
        private async Task CargarCategoriasAsync()
        {
            await ExecuteAsync(async () =>
            {
                var response = await DenunciaService.ObtenerCategoriasAsync();
                
                if (HandleApiResponse(response))
                {
                    Categorias.Clear();
                    if (response.Data != null)
                    {
                        foreach (var categoria in response.Data)
                        {
                            Categorias.Add(categoria);
                        }
                    }
                }
            }, "Cargando categorías...");
        }

        [RelayCommand]
        private void CategoriaSeleccionadaChanged()
        {
            Subcategorias.Clear();
            SubcategoriaSeleccionada = null;

            if (CategoriaSeleccionada?.Subcategorias != null)
            {
                foreach (var subcategoria in CategoriaSeleccionada.Subcategorias)
                {
                    Subcategorias.Add(subcategoria);
                }
            }

            ValidateCanSubmit();
        }

        [RelayCommand]
        private async Task ObtenerUbicacionAsync()
        {
            if (!IsLocationEnabled) return;

            await ExecuteAsync(async () =>
            {
                // Verificar permisos
                var hasPermission = await _permissionsService.CheckLocationPermissionAsync();
                if (!hasPermission)
                {
                    var granted = await _permissionsService.RequestLocationPermissionAsync();
                    if (!granted)
                    {
                        IsLocationEnabled = false;
                        DireccionActual = "Permisos de ubicación denegados";
                        return;
                    }
                }

                // Obtener ubicación
                var location = await _locationService.GetCurrentLocationAsync();
                if (location != null)
                {
                    Latitud = location.Latitude;
                    Longitud = location.Longitude;

                    // Obtener dirección
                    var address = await _locationService.GetAddressAsync(location.Latitude, location.Longitude);
                    DireccionActual = address ?? $"Lat: {location.Latitude:F6}, Lng: {location.Longitude:F6}";
                }
                else
                {
                    DireccionActual = "No se pudo obtener la ubicación";
                }
            }, "Obteniendo ubicación...");
        }

        [RelayCommand]
        private async Task SeleccionarImagenesAsync()
        {
            if (ImagenesSeleccionadas.Count >= ApiConfig.MaxImagesPerDenuncia)
            {
                ShowError($"Máximo {ApiConfig.MaxImagesPerDenuncia} imágenes permitidas");
                return;
            }

            try
            {
                var hasPermission = await _permissionsService.CheckCameraPermissionAsync();
                if (!hasPermission)
                {
                    var granted = await _permissionsService.RequestCameraPermissionAsync();
                    if (!granted)
                    {
                        ShowError("Permisos de cámara requeridos");
                        return;
                    }
                }

                var images = await _mediaService.PickImagesAsync(ApiConfig.MaxImagesPerDenuncia - ImagenesSeleccionadas.Count);
                
                if (images?.Any() == true)
                {
                    foreach (var image in images)
                    {
                        if (ApiConfig.IsValidImageFile(image.FileName, image.FileSize))
                        {
                            ImagenesSeleccionadas.Add(image);
                        }
                        else
                        {
                            ShowError($"Imagen '{image.FileName}' no es válida");
                        }
                    }
                    
                    UpdateCanAddMoreImages();
                }
            }
            catch (Exception ex)
            {
                ShowError($"Error al seleccionar imágenes: {ex.Message}");
            }
        }

        [RelayCommand]
        private async Task TomarFotoAsync()
        {
            if (ImagenesSeleccionadas.Count >= ApiConfig.MaxImagesPerDenuncia)
            {
                ShowError($"Máximo {ApiConfig.MaxImagesPerDenuncia} imágenes permitidas");
                return;
            }

            try
            {
                var hasPermission = await _permissionsService.CheckCameraPermissionAsync();
                if (!hasPermission)
                {
                    var granted = await _permissionsService.RequestCameraPermissionAsync();
                    if (!granted)
                    {
                        ShowError("Permisos de cámara requeridos");
                        return;
                    }
                }

                var photo = await _mediaService.TakePhotoAsync();
                
                if (photo != null)
                {
                    if (ApiConfig.IsValidImageFile(photo.FileName, photo.FileSize))
                    {
                        ImagenesSeleccionadas.Add(photo);
                        UpdateCanAddMoreImages();
                    }
                    else
                    {
                        ShowError("La foto tomada no es válida");
                    }
                }
            }
            catch (Exception ex)
            {
                ShowError($"Error al tomar foto: {ex.Message}");
            }
        }

        [RelayCommand]
        private void RemoverImagen(MediaFile imagen)
        {
            ImagenesSeleccionadas.Remove(imagen);
            UpdateCanAddMoreImages();
        }

        [RelayCommand]
        private async Task SeleccionarVideoAsync()
        {
            try
            {
                var hasPermission = await _permissionsService.CheckCameraPermissionAsync();
                if (!hasPermission)
                {
                    var granted = await _permissionsService.RequestCameraPermissionAsync();
                    if (!granted)
                    {
                        ShowError("Permisos de cámara requeridos");
                        return;
                    }
                }

                var video = await _mediaService.PickVideoAsync();
                
                if (video != null)
                {
                    if (ApiConfig.IsValidVideoFile(video.FileName, video.FileSize))
                    {
                        VideoSeleccionado = video;
                    }
                    else
                    {
                        ShowError($"Video '{video.FileName}' no es válido");
                    }
                }
            }
            catch (Exception ex)
            {
                ShowError($"Error al seleccionar video: {ex.Message}");
            }
        }

        [RelayCommand]
        private void RemoverVideo()
        {
            VideoSeleccionado = null;
        }

        [RelayCommand]
        private async Task SubmitDenunciaAsync()
        {
            if (!CheckConnectivity()) return;

            // Validar formulario
            var validationResults = new List<ValidationResult>();
            var isValid = Validator.TryValidateObject(this, new ValidationContext(this), validationResults, true);

            if (!isValid)
            {
                var errors = validationResults.Select(v => v.ErrorMessage).Where(e => !string.IsNullOrEmpty(e));
                ShowError(string.Join("\n", errors!));
                return;
            }

            await ExecuteAsync(async () =>
            {
                var nuevaDenuncia = new NuevaDenuncia
                {
                    Titulo = Titulo,
                    Descripcion = Descripcion,
                    IdSubcategoria = SubcategoriaSeleccionada!.Id,
                    Latitud = Latitud,
                    Longitud = Longitud,
                    LugarDescripcion = LugarDescripcion,
                    Denunciante = new Denunciante
                    {
                        NombreCompleto = NombreCompleto,
                        Cedula = Cedula,
                        Correo = Correo,
                        NumeroCelular = NumeroCelular,
                        Direccion = Direccion
                    },
                    ImageFiles = ImagenesSeleccionadas.ToList(),
                    VideoFile = VideoSeleccionado
                };

                var response = await DenunciaService.RegistrarDenunciaAsync(nuevaDenuncia);

                if (HandleApiResponse(response, "Denuncia registrada exitosamente"))
                {
                    CodigoSeguimiento = response.Data?.CodigoSeguimiento ?? string.Empty;
                    ShowSuccessMessage = true;
                }
            }, "Registrando denuncia...");
        }

        [RelayCommand]
        private void NuevaDenuncia()
        {
            LimpiarFormulario();
        }

        [RelayCommand]
        private async Task ConsultarDenunciaAsync()
        {
            if (string.IsNullOrEmpty(CodigoSeguimiento)) return;

            // Navegar a la página de consulta con el código
            // Implementar navegación según el sistema de navegación usado
        }

        #endregion

        #region Validation

        public IEnumerable<ValidationResult> Validate(ValidationContext validationContext)
        {
            var results = new List<ValidationResult>();

            // Validaciones adicionales
            if (SubcategoriaSeleccionada == null)
            {
                results.Add(new ValidationResult("Debe seleccionar una subcategoría", new[] { nameof(SubcategoriaSeleccionada) }));
            }

            // Validar al menos una evidencia multimedia (opcional según requerimientos)
            if (ImagenesSeleccionadas.Count == 0 && VideoSeleccionado == null)
            {
                // Esto es opcional, uncomment si se requiere al menos una evidencia
                // results.Add(new ValidationResult("Debe agregar al menos una imagen o video como evidencia", new[] { nameof(ImagenesSeleccionadas) }));
            }

            return results;
        }

        #endregion

        #region Helper Methods

        private void OnPropertyChanged(object? sender, System.ComponentModel.PropertyChangedEventArgs e)
        {
            if (e.PropertyName is nameof(SubcategoriaSeleccionada) or
                nameof(Titulo) or nameof(Descripcion) or
                nameof(NombreCompleto) or nameof(Cedula) or nameof(NumeroCelular))
            {
                ValidateCanSubmit();
            }
        }

        private void ValidateCanSubmit()
        {
            CanSubmit = !string.IsNullOrWhiteSpace(Titulo) &&
                       !string.IsNullOrWhiteSpace(Descripcion) &&
                       !string.IsNullOrWhiteSpace(NombreCompleto) &&
                       !string.IsNullOrWhiteSpace(Cedula) &&
                       !string.IsNullOrWhiteSpace(NumeroCelular) &&
                       SubcategoriaSeleccionada != null &&
                       !IsBusy;
        }

        private void UpdateCanAddMoreImages()
        {
            CanAddMoreImages = ImagenesSeleccionadas.Count < ApiConfig.MaxImagesPerDenuncia;
        }

        private void LimpiarFormulario()
        {
            Titulo = string.Empty;
            Descripcion = string.Empty;
            LugarDescripcion = string.Empty;
            CategoriaSeleccionada = null;
            SubcategoriaSeleccionada = null;
            ImagenesSeleccionadas.Clear();
            VideoSeleccionado = null;
            NombreCompleto = string.Empty;
            Cedula = string.Empty;
            Correo = string.Empty;
            NumeroCelular = string.Empty;
            Direccion = string.Empty;
            ShowSuccessMessage = false;
            CodigoSeguimiento = string.Empty;
            UpdateCanAddMoreImages();
            ClearError();
        }

        #endregion
    }

    #region Interfaces

    /// <summary>
    /// Interfaz para servicios de ubicación
    /// </summary>
    public interface ILocationService
    {
        Task<LocationInfo?> GetCurrentLocationAsync();
        Task<string?> GetAddressAsync(double latitude, double longitude);
    }

    /// <summary>
    /// Interfaz para servicios de multimedia
    /// </summary>
    public interface IMediaService
    {
        Task<List<MediaFile>?> PickImagesAsync(int maxCount = 3);
        Task<MediaFile?> TakePhotoAsync();
        Task<MediaFile?> PickVideoAsync();
        Task<MediaFile?> RecordVideoAsync();
    }

    /// <summary>
    /// Interfaz para gestión de permisos
    /// </summary>
    public interface IPermissionsService
    {
        Task<bool> CheckLocationPermissionAsync();
        Task<bool> RequestLocationPermissionAsync();
        Task<bool> CheckCameraPermissionAsync();
        Task<bool> RequestCameraPermissionAsync();
        Task<bool> CheckStoragePermissionAsync();
        Task<bool> RequestStoragePermissionAsync();
    }

    /// <summary>
    /// Información de ubicación
    /// </summary>
    public class LocationInfo
    {
        public double Latitude { get; set; }
        public double Longitude { get; set; }
        public double? Altitude { get; set; }
        public double? Accuracy { get; set; }
        public DateTime Timestamp { get; set; }
    }

    #endregion
}
