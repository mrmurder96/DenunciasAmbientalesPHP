using SigmaecApp.Services;

namespace SigmaecApp;

public partial class AppShell : Shell
{
    private readonly AuthService _authService;

    public AppShell(AuthService authService)
    {
        InitializeComponent();
        _authService = authService;
        
        // Configurar rutas de navegación
        RegisterRoutes();
        
        // Configurar visibilidad inicial basada en autenticación
        UpdateShellVisibility();
        
        // Suscribirse a cambios de autenticación
        _authService.AuthenticationChanged += OnAuthenticationChanged;
    }

    private void RegisterRoutes()
    {
        // Rutas públicas
        Routing.RegisterRoute("main", typeof(Views.MainPage));
        Routing.RegisterRoute("nueva-denuncia", typeof(Views.NuevaDenunciaPage));
        Routing.RegisterRoute("consulta-denuncia", typeof(Views.ConsultaDenunciaPage));
        Routing.RegisterRoute("informacion", typeof(Views.InformacionPage));
        Routing.RegisterRoute("login", typeof(Views.LoginPage));
        
        // Rutas protegidas (agencias)
        Routing.RegisterRoute("dashboard", typeof(Views.DashboardPage));
        Routing.RegisterRoute("denuncias-list", typeof(Views.DenunciasListPage));
        Routing.RegisterRoute("denuncia-detalle", typeof(Views.DenunciaDetallePage));
        Routing.RegisterRoute("reportes", typeof(Views.ReportesPage));
        Routing.RegisterRoute("perfil", typeof(Views.PerfilPage));
        
        // Rutas modales
        Routing.RegisterRoute("mapa", typeof(Views.MapaPage));
        Routing.RegisterRoute("camara", typeof(Views.CamaraPage));
        Routing.RegisterRoute("galeria", typeof(Views.GaleriaPage));
        Routing.RegisterRoute("qr-scanner", typeof(Views.QRScannerPage));
    }

    private void UpdateShellVisibility()
    {
        var isAuthenticated = _authService.IsAuthenticated;
        
        // Mostrar/ocultar secciones según autenticación
        PublicSection.IsVisible = !isAuthenticated;
        AgencySection.IsVisible = isAuthenticated;
        
        // Navegar a la sección apropiada
        if (isAuthenticated)
        {
            CurrentItem = AgencySection;
        }
        else
        {
            CurrentItem = PublicSection;
        }
    }

    private void OnAuthenticationChanged(object sender, bool isAuthenticated)
    {
        UpdateShellVisibility();
    }

    protected override void OnDisappearing()
    {
        _authService.AuthenticationChanged -= OnAuthenticationChanged;
        base.OnDisappearing();
    }
}
