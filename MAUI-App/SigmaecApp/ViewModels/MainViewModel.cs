using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using SigmaecApp.Services;
using System.Windows.Input;

namespace SigmaecApp.ViewModels
{
    public partial class MainViewModel : BaseViewModel
    {
        private readonly ApiService _apiService;

        public MainViewModel(ApiService apiService)
        {
            _apiService = apiService;
            Title = "SIGMAEC";
            LoadStatsCommand = new AsyncRelayCommand(LoadStatsAsync);
            NuevaDenunciaCommand = new RelayCommand(() => Shell.Current.GoToAsync("nueva-denuncia"));
            ConsultarDenunciaCommand = new RelayCommand(() => Shell.Current.GoToAsync("consulta-denuncia"));
            InformacionCommand = new RelayCommand(() => Shell.Current.GoToAsync("informacion"));
            VerMapaCommand = new RelayCommand(() => Shell.Current.GoToAsync("mapa"));
            LoginCommand = new RelayCommand(() => Shell.Current.GoToAsync("login"));
            ScanQRCommand = new RelayCommand(() => Shell.Current.GoToAsync("qr-scanner"));
        }

        [ObservableProperty]
        private int totalDenuncias;

        [ObservableProperty]
        private int denunciasEnProceso;

        [ObservableProperty]
        private int denunciasResueltas;

        [ObservableProperty]
        private string tiempoPromedioResolucion = "0 días";

        public IAsyncRelayCommand LoadStatsCommand { get; }
        public ICommand NuevaDenunciaCommand { get; }
        public ICommand ConsultarDenunciaCommand { get; }
        public ICommand InformacionCommand { get; }
        public ICommand VerMapaCommand { get; }
        public ICommand LoginCommand { get; }
        public ICommand ScanQRCommand { get; }

        private async Task LoadStatsAsync()
        {
            if (IsBusy) return;

            try
            {
                IsBusy = true;

                // Llamar al endpoint de estadísticas públicas
                var response = await _apiService.GetAsync<StatsResponse>("public/stats");

                if (response?.Success == true && response.Data != null)
                {
                    TotalDenuncias = response.Data.TotalDenuncias;
                    DenunciasEnProceso = response.Data.DenunciasEnProceso;
                    DenunciasResueltas = response.Data.DenunciasResueltas;
                    TiempoPromedioResolucion = $"{response.Data.TiempoPromedioResolucionDias} días";
                }
                else
                {
                    // Valores por defecto si no se pueden cargar las estadísticas
                    TotalDenuncias = 0;
                    DenunciasEnProceso = 0;
                    DenunciasResueltas = 0;
                    TiempoPromedioResolucion = "N/A";
                }
            }
            catch (Exception ex)
            {
                // Log del error
                System.Diagnostics.Debug.WriteLine($"Error loading stats: {ex.Message}");
                
                // Valores por defecto en caso de error
                TotalDenuncias = 0;
                DenunciasEnProceso = 0;
                DenunciasResueltas = 0;
                TiempoPromedioResolucion = "N/A";
            }
            finally
            {
                IsBusy = false;
            }
        }
    }

    // Modelo para respuesta de estadísticas
    public class StatsResponse
    {
        public int TotalDenuncias { get; set; }
        public int DenunciasEnProceso { get; set; }
        public int DenunciasResueltas { get; set; }
        public int TiempoPromedioResolucionDias { get; set; }
    }
}
