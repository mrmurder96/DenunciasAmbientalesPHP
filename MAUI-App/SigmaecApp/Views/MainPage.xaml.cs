using SigmaecApp.ViewModels;

namespace SigmaecApp.Views;

public partial class MainPage : ContentPage
{
    public MainPage(MainViewModel viewModel)
    {
        InitializeComponent();
        BindingContext = viewModel;
    }

    protected override async void OnAppearing()
    {
        base.OnAppearing();
        
        // Cargar estadísticas cuando aparece la página
        if (BindingContext is MainViewModel viewModel)
        {
            await viewModel.LoadStatsCommand.ExecuteAsync(null);
        }
    }
}
