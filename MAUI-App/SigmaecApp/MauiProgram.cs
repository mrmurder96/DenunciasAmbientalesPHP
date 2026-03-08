using Microsoft.Extensions.Logging;
using CommunityToolkit.Maui;
using SigmaecApp.Services;
using SigmaecApp.ViewModels;
using SigmaecApp.Views;

namespace SigmaecApp;

public static class MauiProgram
{
    public static MauiApp CreateMauiApp()
    {
        var builder = MauiApp.CreateBuilder();
        builder
            .UseMauiApp<App>()
            .UseMauiCommunityToolkit()
            .UseMauiMaps()
            .ConfigureFonts(fonts =>
            {
                fonts.AddFont("OpenSans-Regular.ttf", "OpenSansRegular");
                // Roboto fonts will be added when needed
                // fonts.AddFont("Roboto-Regular.ttf", "RobotoRegular");
                // fonts.AddFont("Roboto-Bold.ttf", "RobotoBold");
                // fonts.AddFont("Roboto-Medium.ttf", "RobotoMedium");
                // fonts.AddFont("Roboto-Light.ttf", "RobotoLight");
                // fonts.AddFont("MaterialIcons-Regular.ttf", "MaterialIconsRegular");
            });

        // ================================================
        // CONFIGURACIÓN DE SERVICIOS
        // ================================================

        // HTTP Client
        builder.Services.AddHttpClient();

        // Servicios de API
        builder.Services.AddScoped<ApiService>();
        builder.Services.AddScoped<AuthService>();
        builder.Services.AddScoped<DenunciaService>();

        // ViewModels (solo los implementados)
        builder.Services.AddTransient<MainViewModel>();
        builder.Services.AddTransient<LoginViewModel>();
        builder.Services.AddTransient<NuevaDenunciaViewModel>();

        // Páginas (solo las implementadas)
        builder.Services.AddTransient<MainPage>();
        builder.Services.AddTransient<LoginPage>();

        // ================================================
        // LOGGING
        // ================================================

#if DEBUG
        builder.Logging.AddDebug();
        builder.Services.AddLogging(configure => configure.AddDebug());
#endif

        return builder.Build();
    }
}
