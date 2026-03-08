using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using System.Collections.ObjectModel;
using SigmaecApp.Models;
using SigmaecApp.Services;

namespace SigmaecApp.ViewModels
{
    /// <summary>
    /// ViewModel base con funcionalidad común para todos los ViewModels
    /// </summary>
    public abstract partial class BaseViewModel : ObservableObject
    {
        #region Fields

        [ObservableProperty]
        private bool _isBusy;

        [ObservableProperty]
        private bool _isRefreshing;

        [ObservableProperty]
        private string _title = string.Empty;

        [ObservableProperty]
        private string _errorMessage = string.Empty;

        [ObservableProperty]
        private bool _hasError;

        #endregion

        #region Services

        protected readonly AuthService AuthService;
        protected readonly DenunciaService DenunciaService;

        #endregion

        #region Constructor

        protected BaseViewModel(
            AuthService authService,
            DenunciaService denunciaService)
        {
            AuthService = authService;
            DenunciaService = denunciaService;
        }

        #endregion

        #region Commands

        [RelayCommand]
        public virtual async Task RefreshAsync()
        {
            if (IsBusy) return;

            try
            {
                IsRefreshing = true;
                ClearError();
                await OnRefreshAsync();
            }
            catch (Exception ex)
            {
                ShowError($"Error al actualizar: {ex.Message}");
            }
            finally
            {
                IsRefreshing = false;
            }
        }

        [RelayCommand]
        public virtual void ClearError()
        {
            HasError = false;
            ErrorMessage = string.Empty;
        }

        #endregion

        #region Virtual Methods

        /// <summary>
        /// Método virtual para implementar la lógica de refresh en ViewModels derivados
        /// </summary>
        protected virtual Task OnRefreshAsync()
        {
            return Task.CompletedTask;
        }

        /// <summary>
        /// Método virtual que se llama cuando cambia la conectividad
        /// </summary>
        protected virtual void OnConnectivityChanged(bool isConnected)
        {
            // Override en ViewModels derivados si es necesario
        }

        #endregion

        #region Helper Methods

        /// <summary>
        /// Ejecuta una operación asíncrona con manejo de errores común
        /// </summary>
        protected async Task ExecuteAsync(Func<Task> operation, string? loadingMessage = null)
        {
            if (IsBusy) return;

            try
            {
                IsBusy = true;
                ClearError();

                if (!string.IsNullOrEmpty(loadingMessage))
                {
                    // Aquí podrías mostrar un loading indicator con el mensaje
                }

                await operation();
            }
            catch (Exception ex)
            {
                ShowError(ex.Message);
            }
            finally
            {
                IsBusy = false;
            }
        }

        /// <summary>
        /// Ejecuta una operación asíncrona con resultado y manejo de errores
        /// </summary>
        protected async Task<T?> ExecuteAsync<T>(Func<Task<T>> operation, string? loadingMessage = null)
        {
            if (IsBusy) return default;

            try
            {
                IsBusy = true;
                ClearError();

                if (!string.IsNullOrEmpty(loadingMessage))
                {
                    // Aquí podrías mostrar un loading indicator con el mensaje
                }

                return await operation();
            }
            catch (Exception ex)
            {
                ShowError(ex.Message);
                return default;
            }
            finally
            {
                IsBusy = false;
            }
        }

        /// <summary>
        /// Procesa una respuesta de API y maneja errores
        /// </summary>
        protected bool HandleApiResponse<T>(ApiResponse<T> response, string? successMessage = null)
        {
            if (response.Success)
            {
                ClearError();
                if (!string.IsNullOrEmpty(successMessage))
                {
                    ShowSuccess(successMessage);
                }
                return true;
            }
            else
            {
                var errorMsg = response.Message;
                if (response.Errors?.Any() == true)
                {
                    errorMsg += "\n" + string.Join("\n", response.Errors);
                }
                ShowError(errorMsg);
                return false;
            }
        }

        /// <summary>
        /// Muestra un mensaje de error
        /// </summary>
        protected virtual void ShowError(string message)
        {
            ErrorMessage = message;
            HasError = true;
        }

        /// <summary>
        /// Muestra un mensaje de éxito
        /// </summary>
        protected virtual void ShowSuccess(string message)
        {
            // Override en ViewModels derivados para mostrar toast/snackbar
        }

        /// <summary>
        /// Verifica si hay conectividad y muestra error si no la hay
        /// </summary>
        protected bool CheckConnectivity()
        {
            if (!IsConnected)
            {
                ShowError("Sin conexión a internet. Verifique su conexión.");
                return false;
            }
            return true;
        }

        /// <summary>
        /// Verifica si el usuario está autenticado
        /// </summary>
        protected bool CheckAuthentication()
        {
            if (!AuthService.IsAuthenticated)
            {
                ShowError("Debe iniciar sesión para realizar esta acción.");
                return false;
            }
            return true;
        }

        #endregion

        #region Event Handlers

        private void OnConnectivityChanged(object? sender, bool isConnected)
        {
            IsConnected = isConnected;
            OnConnectivityChanged(isConnected);
        }

        #endregion

        #region Disposal

        public virtual void Dispose()
        {
            ConnectivityService.ConnectivityChanged -= OnConnectivityChanged;
        }

        #endregion
    }

    /// <summary>
    /// ViewModel base para listas con paginación
    /// </summary>
    public abstract partial class BaseListViewModel<T> : BaseViewModel where T : class
    {
        #region Fields

        [ObservableProperty]
        private ObservableCollection<T> _items = new();

        [ObservableProperty]
        private bool _isLoadingMore;

        [ObservableProperty]
        private bool _hasMoreItems = true;

        [ObservableProperty]
        private int _currentPage = 1;

        [ObservableProperty]
        private int _totalItems;

        [ObservableProperty]
        private string _searchText = string.Empty;

        [ObservableProperty]
        private T? _selectedItem;

        private const int DefaultPageSize = 10;

        #endregion

        #region Constructor

        protected BaseListViewModel(
            AuthService authService,
            DenunciaService denunciaService,
            IConnectivityService connectivityService)
            : base(authService, denunciaService, connectivityService)
        {
        }

        #endregion

        #region Commands

        [RelayCommand]
        public async Task LoadMoreAsync()
        {
            if (IsLoadingMore || !HasMoreItems || IsBusy) return;

            try
            {
                IsLoadingMore = true;
                CurrentPage++;
                
                var newItems = await LoadItemsAsync(CurrentPage, DefaultPageSize);
                
                if (newItems?.Any() == true)
                {
                    foreach (var item in newItems)
                    {
                        Items.Add(item);
                    }
                }
                else
                {
                    HasMoreItems = false;
                }
            }
            catch (Exception ex)
            {
                CurrentPage--; // Revertir el incremento de página
                ShowError($"Error al cargar más elementos: {ex.Message}");
            }
            finally
            {
                IsLoadingMore = false;
            }
        }

        [RelayCommand]
        public async Task SearchAsync()
        {
            await ReloadAsync();
        }

        [RelayCommand]
        public async Task ReloadAsync()
        {
            Items.Clear();
            CurrentPage = 1;
            HasMoreItems = true;
            await RefreshAsync();
        }

        [RelayCommand]
        public virtual void ItemSelected(T? item)
        {
            SelectedItem = item;
            if (item != null)
            {
                OnItemSelected(item);
            }
        }

        #endregion

        #region Abstract Methods

        /// <summary>
        /// Método abstracto para cargar elementos de la fuente de datos
        /// </summary>
        protected abstract Task<IEnumerable<T>?> LoadItemsAsync(int page, int pageSize);

        #endregion

        #region Virtual Methods

        /// <summary>
        /// Se llama cuando se selecciona un elemento
        /// </summary>
        protected virtual void OnItemSelected(T item)
        {
            // Override en ViewModels derivados
        }

        protected override async Task OnRefreshAsync()
        {
            if (!CheckConnectivity()) return;

            try
            {
                var items = await LoadItemsAsync(CurrentPage, DefaultPageSize);
                
                Items.Clear();
                
                if (items?.Any() == true)
                {
                    foreach (var item in items)
                    {
                        Items.Add(item);
                    }
                    HasMoreItems = items.Count() >= DefaultPageSize;
                }
                else
                {
                    HasMoreItems = false;
                }
            }
            catch (Exception ex)
            {
                ShowError($"Error al cargar datos: {ex.Message}");
            }
        }

        #endregion

        #region Helper Methods

        /// <summary>
        /// Actualiza la información de paginación
        /// </summary>
        protected void UpdatePagination(PaginationInfo? pagination)
        {
            if (pagination != null)
            {
                TotalItems = pagination.TotalItems != 0 ? pagination.TotalItems : pagination.Total;
                HasMoreItems = CurrentPage < (pagination.TotalPages != 0 ? pagination.TotalPages : pagination.TotalPagesAlt);
            }
        }

        /// <summary>
        /// Filtra elementos localmente
        /// </summary>
        protected void FilterItemsLocally(Func<T, bool> predicate)
        {
            var filteredItems = Items.Where(predicate).ToList();
            Items.Clear();
            foreach (var item in filteredItems)
            {
                Items.Add(item);
            }
        }

        #endregion
    }
}
