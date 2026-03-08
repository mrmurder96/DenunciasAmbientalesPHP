using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using SigmaecApp.Models;
using SigmaecApp.Services;
using System.ComponentModel.DataAnnotations;
using System.Windows.Input;

namespace SigmaecApp.ViewModels
{
    public partial class LoginViewModel : BaseViewModel
    {
        private readonly AuthService _authService;

        public LoginViewModel(AuthService authService)
        {
            _authService = authService;
            Title = "Iniciar Sesión";
            
            LoginCommand = new AsyncRelayCommand(LoginAsync, () => CanLogin);
            OlvidoContrasenaCommand = new RelayCommand(() => Shell.Current.GoToAsync("recuperar-contrasena"));
            VolverInicioCommand = new RelayCommand(() => Shell.Current.GoToAsync("//main"));
        }

        [ObservableProperty]
        [NotifyCanExecuteChangedFor(nameof(LoginCommand))]
        private string usuario = string.Empty;

        [ObservableProperty]
        [NotifyCanExecuteChangedFor(nameof(LoginCommand))]
        private string contrasena = string.Empty;

        [ObservableProperty]
        private bool recordarSesion = true;

        [ObservableProperty]
        private string usuarioError = string.Empty;

        [ObservableProperty]
        private string contrasenaError = string.Empty;

        [ObservableProperty]
        private string errorMessage = string.Empty;

        public bool HasUsuarioError => !string.IsNullOrEmpty(UsuarioError);
        public bool HasContrasenaError => !string.IsNullOrEmpty(ContrasenaError);
        public bool HasError => !string.IsNullOrEmpty(ErrorMessage);

        public bool CanLogin => 
            !string.IsNullOrWhiteSpace(Usuario) && 
            !string.IsNullOrWhiteSpace(Contrasena) && 
            !IsBusy;

        public IAsyncRelayCommand LoginCommand { get; }
        public ICommand OlvidoContrasenaCommand { get; }
        public ICommand VolverInicioCommand { get; }

        private async Task LoginAsync()
        {
            if (IsBusy) return;

            try
            {
                IsBusy = true;
                LimpiarErrores();

                // Validar campos
                if (!ValidarCampos())
                    return;

                var loginRequest = new LoginRequest
                {
                    Usuario = Usuario.Trim(),
                    Contrasena = Contrasena
                };

                var resultado = await _authService.LoginAsync(loginRequest);

                if (resultado.Success)
                {
                    // Guardar sesión si se solicita
                    if (RecordarSesion)
                    {
                        await _authService.SaveSessionAsync();
                    }

                    // Navegar al dashboard
                    await Shell.Current.GoToAsync("//dashboard");
                    
                    // Limpiar formulario
                    LimpiarFormulario();
                }
                else
                {
                    ErrorMessage = resultado.Message ?? "Error al iniciar sesión";
                }
            }
            catch (Exception ex)
            {
                ErrorMessage = "Error de conexión. Por favor, intenta nuevamente.";
                System.Diagnostics.Debug.WriteLine($"Error en login: {ex.Message}");
            }
            finally
            {
                IsBusy = false;
            }
        }

        private bool ValidarCampos()
        {
            bool esValido = true;
            LimpiarErrores();

            // Validar usuario
            if (string.IsNullOrWhiteSpace(Usuario))
            {
                UsuarioError = "El usuario es requerido";
                esValido = false;
            }
            else if (Usuario.Length < 3)
            {
                UsuarioError = "El usuario debe tener al menos 3 caracteres";
                esValido = false;
            }

            // Validar contraseña
            if (string.IsNullOrWhiteSpace(Contrasena))
            {
                ContrasenaError = "La contraseña es requerida";
                esValido = false;
            }
            else if (Contrasena.Length < 6)
            {
                ContrasenaError = "La contraseña debe tener al menos 6 caracteres";
                esValido = false;
            }

            return esValido;
        }

        private void LimpiarErrores()
        {
            UsuarioError = string.Empty;
            ContrasenaError = string.Empty;
            ErrorMessage = string.Empty;
        }

        private void LimpiarFormulario()
        {
            Usuario = string.Empty;
            Contrasena = string.Empty;
            LimpiarErrores();
        }

        partial void OnUsuarioChanged(string value)
        {
            if (!string.IsNullOrEmpty(UsuarioError))
                UsuarioError = string.Empty;
        }

        partial void OnContrasenaChanged(string value)
        {
            if (!string.IsNullOrEmpty(ContrasenaError))
                ContrasenaError = string.Empty;
        }
    }
}
