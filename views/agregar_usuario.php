<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Registro de Nuevo Usuario';

// Conectar a la base de datos para obtener los roles
require_once BASE_PATH . 'utils/db.php';
$db = getDB();
$roles = $db->select('roles', ['idRol', 'nombreRol'], ['estado' => 'A']);

ob_start();
?>

    <!-- Contenido de la vista -->
    <div class="container mx-auto px-4 py-8">
        <div class="card p-6">
            <form id="userForm" method="POST" action="../controllers/UsuariosController.php?action=crear">
                <!-- Sección de Información de Cuenta -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información de Cuenta</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <label for="nombreUsuario" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nombre de Usuario</label>
                            <input type="text" id="nombreUsuario" name="nombreUsuario" class="form-input" placeholder="Ingrese nombre de usuario" required>
                        </div>
                        <div>
                            <label for="contrasena" class="block text-sm font-medium text-gray-700 mb-1 required-field">Contraseña</label>
                            <input type="password" id="contrasena" name="contrasena" class="form-input" placeholder="Ingrese contraseña" required>
                        </div>
                        <div>
                            <label for="idRol" class="block text-sm font-medium text-gray-700 mb-1 required-field">Rol</label>
                            <select id="idRol" name="idRol" class="form-select" required>
                                <option value="" disabled selected>Seleccione un rol</option>
                                <?php foreach ($roles as $rol): ?>
                                    <option value="<?php echo htmlspecialchars($rol['idRol']); ?>">
                                        <?php echo htmlspecialchars($rol['nombreRol']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sección de Información Personal -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información Personal</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <label for="cedula" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cédula</label>
                            <input type="text" id="cedula" name="cedula" class="form-input" placeholder="Ingrese número de cédula" required>
                        </div>
                        <div>
                            <label for="nombres" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nombres</label>
                            <input type="text" id="nombres" name="nombres" class="form-input" placeholder="Ingrese nombres" required>
                        </div>
                        <div>
                            <label for="apellidos" class="block text-sm font-medium text-gray-700 mb-1 required-field">Apellidos</label>
                            <input type="text" id="apellidos" name="apellidos" class="form-input" placeholder="Ingrese apellidos" required>
                        </div>
                        <div>
                            <label for="correo" class="block text-sm font-medium text-gray-700 mb-1 required-field">Correo Electrónico</label>
                            <input type="email" id="correo" name="correo" class="form-input" placeholder="Ingrese correo electrónico" required>
                        </div>
                        <div>
                            <label for="telefonoCelular" class="block text-sm font-medium text-gray-700 mb-1 required-field">Teléfono Celular</label>
                            <input type="tel" id="telefonoCelular" name="telefonoCelular" class="form-input" placeholder="Ingrese teléfono celular" required>
                        </div>
                        <div>
                            <label for="telefonoFijo" class="block text-sm font-medium text-gray-700 mb-1">Teléfono Fijo</label>
                            <input type="tel" id="telefonoFijo" name="telefonoFijo" class="form-input" placeholder="Ingrese teléfono fijo">
                        </div>
                        <div class="md:col-span-2">
                            <label for="direccion" class="block text-sm font-medium text-gray-700 mb-1 required-field">Dirección</label>
                            <input type="text" id="direccion" name="direccion" class="form-input" placeholder="Ingrese dirección completa" required>
                        </div>
                        <div>
                            <label for="genero" class="block text-sm font-medium text-gray-700 mb-1 required-field">Género</label>
                            <select id="genero" name="genero" class="form-select" required>
                                <option value="" disabled selected>Seleccione género</option>
                                <option value="M">Masculino</option>
                                <option value="F">Femenino</option>
                                <option value="O">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label for="fechaNacimiento" class="block text-sm font-medium text-gray-700 mb-1 required-field">Fecha de Nacimiento</label>
                            <input type="date" id="fechaNacimiento" name="fechaNacimiento" class="form-input" required>
                        </div>
                        <div>
                            <label for="estadoCivil" class="block text-sm font-medium text-gray-700 mb-1 required-field">Estado Civil</label>
                            <select id="estadoCivil" name="estadoCivil" class="form-select" required>
                                <option value="" disabled selected>Seleccione estado civil</option>
                                <option value="soltero">Soltero/a</option>
                                <option value="casado">Casado/a</option>
                                <option value="divorciado">Divorciado/a</option>
                                <option value="viudo">Viudo/a</option>
                                <option value="unionLibre">Unión Libre</option>
                            </select>
                        </div>
                        <div>
                            <label for="nacionalidad" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nacionalidad</label>
                            <input type="text" id="nacionalidad" name="nacionalidad" class="form-input" placeholder="Ingrese nacionalidad" required>
                        </div>
                    </div>
                </div>

                <!-- Sección de Ubicación -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Ubicación</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="provincia" class="block text-sm font-medium text-gray-700 mb-1 required-field">Provincia</label>
                            <select id="provincia" name="provincia" class="form-select" required>
                                <option value="" disabled selected>Seleccione provincia</option>
                                <option value="azuay">Azuay</option>
                                <option value="bolivar">Bolívar</option>
                                <option value="canar">Cañar</option>
                                <option value="carchi">Carchi</option>
                                <option value="chimborazo">Chimborazo</option>
                                <option value="cotopaxi">Cotopaxi</option>
                                <option value="elOro">El Oro</option>
                                <option value="esmeraldas">Esmeraldas</option>
                                <option value="galapagos">Galápagos</option>
                                <option value="guayas">Guayas</option>
                                <option value="imbabura">Imbabura</option>
                                <option value="loja">Loja</option>
                                <option value="losRios">Los Ríos</option>
                                <option value="manabi">Manabí</option>
                                <option value="moronaSantiago">Morona Santiago</option>
                                <option value="napo">Napo</option>
                                <option value="orellana">Orellana</option>
                                <option value="pastaza">Pastaza</option>
                                <option value="pichincha">Pichincha</option>
                                <option value="santaElena">Santa Elena</option>
                                <option value="santosDomingo">Santo Domingo de los Tsáchilas</option>
                                <option value="sucumbios">Sucumbíos</option>
                                <option value="tungurahua">Tungurahua</option>
                                <option value="zamoraChinchipe">Zamora Chinchipe</option>
                            </select>
                        </div>
                        <div>
                            <label for="canton" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cantón</label>
                            <select id="canton" name="canton" class="form-select" required>
                                <option value="" disabled selected>Seleccione cantón</option>
                            </select>
                        </div>
                        <div>
                            <label for="parroquia" class="block text-sm font-medium text-gray-700 mb-1 required-field">Parroquia</label>
                            <select id="parroquia" name="parroquia" class="form-select" required>
                                <option value="" disabled selected>Seleccione parroquia</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sección de Información Laboral -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información Laboral</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="cargo" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cargo</label>
                            <input type="text" id="cargo" name="cargo" class="form-input" placeholder="Ingrese cargo" required>
                        </div>
                        <div>
                            <label for="institucion" class="block text-sm font-medium text-gray-700 mb-1 required-field">Institución</label>
                            <input type="text" id="institucion" name="institucion" class="form-input" placeholder="Ingrese institución" required>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="flex justify-end space-x-4 mt-8">
                    <button type="button" class="btn btn-outline">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Estilos específicos para la vista -->
    <style>
        :root {
            --color1: #427a35;
            --color2: #316428;
            --color3: #214e1b;
            --color4: #10370d;
            --color5: #002100;
            --transition: all 0.3s ease;
        }

        .card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: var(--transition);
        }

        .form-input {
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            width: 100%;
            transition: var(--transition);
        }

        .form-input:focus {
            border-color: var(--color1);
            box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.2);
            outline: none;
        }

        .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            width: 100%;
            transition: var(--transition);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .form-select:focus {
            border-color: var(--color1);
            box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.2);
            outline: none;
        }

        .btn {
            transition: var(--transition);
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
        }

        .btn-primary {
            background-color: var(--color2);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--color3);
        }

        .btn-outline {
            border: 2px solid var(--color2);
            color: var(--color2);
        }

        .btn-outline:hover {
            background-color: var(--color2);
            color: white;
        }

        .form-section {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-section:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }

        .required-field::after {
            content: "*";
            color: #ef4444;
            margin-left: 0.25rem;
        }
    </style>

    <!-- Scripts específicos para la vista -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Datos completos de provincias, cantones y parroquias
            const ubicaciones = {
                azuay: {
                    cantones: ['Cuenca', 'Gualaceo', 'Paute', 'Sigsig', 'Chordeleg', 'El Pan', 'Sevilla de Oro', 'Guachapala', 'Camilo Ponce Enríquez', 'Santa Isabel', 'Nabón', 'Oña', 'Pucará', 'San Fernando', 'Girón'],
                    parroquias: {
                        'Cuenca': ['Bellavista', 'Cañaribamba', 'El Batán', 'El Sagrario', 'El Vecino', 'Gil Ramírez Dávalos', 'Huaynacapac', 'Machángara', 'Monay', 'San Blas', 'San Sebastián', 'Sucre', 'Totoracocha', 'Yanuncay'],
                        'Gualaceo': ['Daniel Córdova Toral', 'Gualaceo', 'Jadán', 'Mariano Moreno', 'Remigio Crespo Toral', 'San Juan', 'Zhidmad'],
                        'Paute': ['Bulán', 'Chicán', 'Dugdug', 'El Cabo', 'Guarainag', 'Paute', 'San Cristóbal', 'Tomebamba'],
                        'Sigsig': ['Cuchil', 'Gima', 'Güel', 'Ludo', 'San Bartolomé', 'San José de Raranga', 'Sigsig'],
                        'Chordeleg': ['Chordeleg', 'La Unión', 'Luis Galarza Orellana', 'Principal', 'San Martín de Puzhio'],
                        'El Pan': ['El Pan', 'San Vicente'],
                        'Sevilla de Oro': ['Amaluza', 'Palmas', 'Sevilla de Oro'],
                        'Guachapala': ['Guachapala'],
                        'Camilo Ponce Enríquez': ['Camilo Ponce Enríquez', 'El Carmen de Pijilí'],
                        'Santa Isabel': ['Abdón Calderón', 'Santa Isabel', 'Zhagñay'],
                        'Nabón': ['Cochapata', 'El Progreso', 'Las Nieves', 'Nabón', 'Oña'],
                        'Oña': ['Oña', 'Susudel'],
                        'Pucará': ['Pucará', 'San Rafael de Sharug'],
                        'San Fernando': ['Chumblín', 'San Fernando'],
                        'Girón': ['Girón', 'San Gerardo']
                    }
                },
                bolivar: {
                    cantones: ['Guaranda', 'Chillanes', 'Chimbo', 'Echeandía', 'San Miguel', 'Caluma', 'Las Naves'],
                    parroquias: {
                        'Guaranda': ['Ángel Polibio Chávez', 'Gabriel Ignacio Veintimilla', 'Guanujo', 'Guaranda', 'Julio Moreno', 'Salinas', 'San Lorenzo', 'Simiatug'],
                        'Chillanes': ['Chillanes', 'San José del Tambo'],
                        'Chimbo': ['Asunción', 'Chimbo', 'La Magdalena', 'Telimbela'],
                        'Echeandía': ['Echeandía'],
                        'San Miguel': ['Balsapamba', 'Bilován', 'Régulo de Mora', 'San Miguel', 'San Pablo de Atenas', 'Santiago'],
                        'Caluma': ['Caluma'],
                        'Las Naves': ['Las Naves']
                    }
                },
                canar: {
                    cantones: ['Azogues', 'Biblián', 'Cañar', 'La Troncal', 'El Tambo', 'Déleg', 'Suscal'],
                    parroquias: {
                        'Azogues': ['Aurelio Bayas', 'Azogues', 'Borrero', 'Cojitambo', 'Guapán', 'Javier Loyola', 'Luis Cordero', 'Pindilig', 'Rivera', 'San Francisco', 'San Miguel', 'Taday'],
                        'Biblián': ['Biblián', 'Nazón', 'Turupamba'],
                        'Cañar': ['Chontamarca', 'Cañar', 'Chorocopte', 'Ducur', 'General Morales', 'Gualleturo', 'Honorato Vásquez', 'Ingapirca', 'San Antonio', 'Ventura', 'Zhud'],
                        'La Troncal': ['La Troncal', 'Manuel J. Calle', 'Pancho Negro'],
                        'El Tambo': ['El Tambo'],
                        'Déleg': ['Déleg', 'Solano'],
                        'Suscal': ['Suscal']
                    }
                },
                carchi: {
                    cantones: ['Tulcán', 'Bolívar', 'Espejo', 'Mira', 'Montúfar', 'San Pedro de Huaca'],
                    parroquias: {
                        'Tulcán': ['González Suárez', 'Tulcán', 'El Carmelo', 'Huacalera', 'Mariscal Sucre', 'Santa Martha de Cuba'],
                        'Bolívar': ['Bolívar', 'García Moreno', 'Los Andes', 'Monte Olivo', 'San Rafael', 'San Vicente de Pusir'],
                        'Espejo': ['27 de Septiembre', 'Concepción', 'El Ángel', 'El Goaltal', 'La Libertad', 'San Isidro'],
                        'Mira': ['Concepción', 'Jijón y Caamaño', 'Juan Montalvo', 'Mira'],
                        'Montúfar': ['Cristóbal Colón', 'González Suárez', 'La Paz', 'Piartal', 'San Gabriel', 'San José'],
                        'San Pedro de Huaca': ['Huaca', 'Mariscal Sucre']
                    }
                },
                chimborazo: {
                    cantones: ['Riobamba', 'Alausí', 'Colta', 'Chambo', 'Chunchi', 'Guamote', 'Guano', 'Pallatanga', 'Penipe', 'Cumandá'],
                    parroquias: {
                        'Riobamba': ['Cacha', 'Calpi', 'Cubes', 'Flores', 'Licán', 'Lizarzaburu', 'Maldonado', 'Pungalá', 'Químiag', 'San Juan', 'San Luis', 'Veloz', 'Yaruquíes'],
                        'Alausí': ['Achupallas', 'Cumandá', 'Guasuntos', 'Huigra', 'Multitud', 'Pistishí', 'Pumallacta', 'Sevilla', 'Sibambe', 'Tixán'],
                        'Colta': ['Cajabamba', 'Columbe', 'Juan de Velasco', 'Santiago de Quito'],
                        'Chambo': ['Chambo'],
                        'Chunchi': ['Capzol', 'Compud', 'Gonzol', 'Llagos', 'Chunchi'],
                        'Guamote': ['Cebadas', 'Guamote', 'Palmira'],
                        'Guano': ['El Rosario', 'Guano', 'Ilapo', 'La Matriz', 'San Andrés', 'San Isidro de Patulú', 'San José de Chazo', 'Santa Fe de Galán', 'Valparaíso'],
                        'Pallatanga': ['Pallatanga'],
                        'Penipe': ['Bayushig', 'Bilbao', 'El Altar', 'Matus', 'Penipe', 'Puela', 'San Antonio de Bayushig'],
                        'Cumandá': ['Cumandá']
                    }
                },
                cotopaxi: {
                    cantones: ['Latacunga', 'La Maná', 'Pangua', 'Pujilí', 'Salcedo', 'Saquisilí', 'Sigchos'],
                    parroquias: {
                        'Latacunga': ['Alaques', 'Belisario Quevedo', 'Eloy Alfaro', 'Ignacio Flores', 'Juan Montalvo', 'La Matriz', 'San Buenaventura', 'Toacaso'],
                        'La Maná': ['El Carmen', 'El Triunfo', 'Guasaganda', 'La Maná', 'Pucayacu'],
                        'Pangua': ['El Corazón', 'Moraspungo', 'Pinllopata', 'Ramón Campaña'],
                        'Pujilí': ['Angamarca', 'Chugchilán', 'Guangaje', 'Isinliví', 'La Victoria', 'Pilaló', 'Pujilí', 'Tingo', 'Zumbahua'],
                        'Salcedo': ['Antonio José Holguín', 'Cusubamba', 'Mulalillo', 'Mulliquindil', 'Pansaleo', 'San Miguel'],
                        'Saquisilí': ['Canchagua', 'Chantilin', 'Cochanancay', 'Saquisilí'],
                        'Sigchos': ['Chugchilán', 'Isinliví', 'Las Pampas', 'Palo Quemado', 'Sigchos']
                    }
                },
                elOro: {
                    cantones: ['Machala', 'Arenillas', 'Atahualpa', 'Balsas', 'Chilla', 'El Guabo', 'Huaquillas', 'Marcabelí', 'Pasaje', 'Piñas', 'Portovelo', 'Santa Rosa', 'Zaruma', 'Las Lajas'],
                    parroquias: {
                        'Machala': ['El Cambio', 'El Retiro', 'La Providencia', 'Machala', 'Puerto Bolívar'],
                        'Arenillas': ['Arenillas', 'Chacras', 'Palmales'],
                        'Atahualpa': ['Cordoncillo', 'Milagro', 'Paccha', 'San Juan de Cerro Azul'],
                        'Balsas': ['Balsas', 'Bellavista'],
                        'Chilla': ['Chilla'],
                        'El Guabo': ['Barbones', 'El Guabo', 'La Iberia', 'Tendales'],
                        'Huaquillas': ['Ecuador', 'Huaquillas', 'Milton Reyes', 'Unión Lojana'],
                        'Marcabelí': ['El Ingenio', 'Marcabelí'],
                        'Pasaje': ['Buenavista', 'Cañaquemada', 'La Peaña', 'Loma de Franco', 'Pasaje', 'Progreso'],
                        'Piñas': ['Capiro', 'La Bocana', 'Moromoro', 'Piedras', 'Piñas', 'Saracay'],
                        'Portovelo': ['Curtincapa', 'Morales', 'Portovelo', 'Salatí'],
                        'Santa Rosa': ['Bellamaría', 'Jambelí', 'Jumón', 'Puerto Jelí', 'Santa Rosa', 'Torata'],
                        'Zaruma': ['Arcapamba', 'Guanazán', 'Huertas', 'Malvas', 'Muluncay Grande', 'Sabanilla', 'Zaruma'],
                        'Las Lajas': ['La Libertad', 'La Victoria', 'Platanillos']
                    }
                },
                esmeraldas: {
                    cantones: ['Esmeraldas', 'Eloy Alfaro', 'Muisne', 'Quinindé', 'San Lorenzo', 'Atacames', 'Rioverde'],
                    parroquias: {
                        'Esmeraldas': ['Bartolomé Ruiz', 'Esmeraldas', 'Luis Tello', 'Simón Plata Torres', '5 de Agosto'],
                        'Eloy Alfaro': ['Anchayacu', 'Atahualpa', 'Colón Eloy', 'San José de Cayapas', 'Telembí'],
                        'Muisne': ['Bolívar', 'Muisne', 'San Gregorio', 'San José de Chamanga'],
                        'Quinindé': ['Cube', 'La Unión', 'Malimpia', 'Rosa Zárate', 'Viche'],
                        'San Lorenzo': ['Alto Tambo', 'Carondelet', 'San Lorenzo', 'Santa Rita'],
                        'Atacames': ['Atacames', 'La Unión', 'Sua', 'Tonsupa'],
                        'Rioverde': ['Chumundé', 'Lagarto', 'Montalvo', 'Rocafuerte']
                    }
                },
                galapagos: {
                    cantones: ['San Cristóbal', 'Santa Cruz', 'Isabela'],
                    parroquias: {
                        'San Cristóbal': ['El Progreso', 'Puerto Baquerizo Moreno', 'Tomás de Berlanga'],
                        'Santa Cruz': ['Bellavista', 'Puerto Ayora', 'Santa Rosa'],
                        'Isabela': ['Puerto Villamil', 'Tomás de Berlanga']
                    }
                },
                guayas: {
                    cantones: ['Guayaquil', 'Daule', 'Durán', 'Milagro', 'Samborondón', 'Balao', 'Balzar', 'Colimes', 'El Empalme', 'El Triunfo', 'General Antonio Elizalde', 'Isidro Ayora', 'Lomas de Sargentillo', 'Marcelino Maridueña', 'Nobol', 'Palestina', 'Pedro Carbo', 'Playas', 'Salitre', 'Santa Lucía', 'Simón Bolívar', 'Yaguachi'],
                    parroquias: {
                        'Guayaquil': ['Ayacucho', 'Bolívar', 'Carbo', 'Febres Cordero', 'García Moreno', 'Letamendi', 'Nueve de Octubre', 'Olmedo', 'Roca', 'Rocafuerte', 'Sucre', 'Tarqui', 'Urdaneta', 'Ximena'],
                        'Daule': ['Daule', 'Juan Bautista Aguirre', 'Laurel', 'Limonal', 'Los Lojas'],
                        'Durán': ['Eloy Alfaro', 'El Recreo'],
                        'Milagro': ['Chobo', 'Mariscal Sucre', 'Milagro', 'Roberto Astudillo'],
                        'Samborondón': ['Samborondón', 'Tarifa'],
                        'Balao': ['Balao'],
                        'Balzar': ['Balzar'],
                        'Colimes': ['Colimes'],
                        'El Empalme': ['El Empalme', 'Velasco Ibarra'],
                        'El Triunfo': ['El Triunfo'],
                        'General Antonio Elizalde': ['General Antonio Elizalde'],
                        'Isidro Ayora': ['Isidro Ayora'],
                        'Lomas de Sargentillo': ['Lomas de Sargentillo'],
                        'Marcelino Maridueña': ['Marcelino Maridueña'],
                        'Nobol': ['Nobol'],
                        'Palestina': ['Palestina'],
                        'Pedro Carbo': ['Pedro Carbo', 'Valle de la Virgen'],
                        'Playas': ['General Villamil Playas'],
                        'Salitre': ['Bocana', 'El Salitre', 'General Vernaza'],
                        'Santa Lucía': ['Santa Lucía'],
                        'Simón Bolívar': ['Simón Bolívar'],
                        'Yaguachi': ['Yaguachi']
                    }
                },
                imbabura: {
                    cantones: ['Ibarra', 'Antonio Ante', 'Cotacachi', 'Otavalo', 'Pimampiro', 'San Miguel de Urcuquí'],
                    parroquias: {
                        'Ibarra': ['Carolina', 'Ibarra', 'San Antonio', 'San Francisco', 'Sagrario'],
                        'Antonio Ante': ['Andrade Marín', 'Atuntaqui', 'Imbaya', 'San José de Chaltura', 'San Roque'],
                        'Cotacachi': ['Apuela', 'García Moreno', 'Imantag', 'Peñaherrera', 'Plaza Gutiérrez', 'Quiroga', 'Sagrario', 'San Francisco'],
                        'Otavalo': ['Eugenio Espejo', 'Jordán', 'Otavalo', 'Peguche', 'San Juan de Ilumán', 'San Luis', 'San Rafael'],
                        'Pimampiro': ['Chuga', 'Mariano Acosta', 'Pimampiro', 'San Francisco de Sigsipamba'],
                        'San Miguel de Urcuquí': ['Cahuasquí', 'La Merced de Buenos Aires', 'Pablo Arenas', 'San Blas', 'Tumbabiro', 'Urcuquí']
                    }
                },
                loja: {
                    cantones: ['Loja', 'Calvas', 'Catamayo', 'Celica', 'Chaguarpamba', 'Espíndola', 'Gonzanamá', 'Macará', 'Paltas', 'Puyango', 'Saraguro', 'Sozoranga', 'Zapotillo', 'Pindal', 'Quilanga', 'Olmedo'],
                    parroquias: {
                        'Loja': ['El Sagrario', 'San Sebastián', 'Sucre', 'Valle', 'Vilcabamba'],
                        'Calvas': ['Cariamanga', 'Chile', 'Colaisaca', 'El Lucero', 'Sanguillín', 'Utuana'],
                        'Catamayo': ['Catamayo', 'San Pedro de la Bendita', 'Zambi'],
                        'Celica': ['Celica', 'Cruzpamba', 'Pózul', 'Sabanilla', 'Tnte. Maximiliano Rodríguez'],
                        'Chaguarpamba': ['Chaguarpamba'],
                        'Espíndola': ['27 de Abril', 'Amaluza', 'Bellavista', 'El Ingenio', 'Jimbura'],
                        'Gonzanamá': ['Changaimina', 'Gonzanamá', 'Nambacola', 'Puricay', 'Sacapalca'],
                        'Macará': ['General Eloy Alfaro', 'La Victoria', 'Macará', 'Sabiango'],
                        'Paltas': ['Catacocha', 'Lauro Guerrero', 'Lourdes', 'Yamana'],
                        'Puyango': ['Alamor', 'Ciano', 'El Arenal', 'El Limo', 'Mercadillo'],
                        'Saraguro': ['El Paraíso de Celén', 'El Tablón', 'Lluzhapa', 'Manú', 'San Antonio de Qumbe', 'San Pablo de Tenta', 'Saraguro', 'Sumaypamba', 'Urdaneta'],
                        'Sozoranga': ['Sozoranga', 'Tacamoros'],
                        'Zapotillo': ['Cazaderos', 'Garzacamba', 'Limones', 'Paletillas', 'Zapotillo'],
                        'Pindal': ['Chaquinal', 'Milagros', 'Pindal'],
                        'Quilanga': ['Fundochamba', 'Quilanga', 'San Antonio de las Aradas'],
                        'Olmedo': ['La Tingue', 'Olmedo']
                    }
                },
                losRios: {
                    cantones: ['Babahoyo', 'Baba', 'Montalvo', 'Puebloviejo', 'Quevedo', 'Urdaneta', 'Ventanas', 'Vinces', 'Palenque', 'Buena Fé', 'Valencia', 'Mocache', 'Quinsaloma'],
                    parroquias: {
                        'Babahoyo': ['Barreiro', 'Caracol', 'Clemente Baquerizo', 'El Salto', 'Febres Cordero', 'La Unión', 'Pimocha'],
                        'Baba': ['Baba', 'Guare', 'Isla de Bejucal'],
                        'Montalvo': ['Montalvo'],
                        'Puebloviejo': ['Puebloviejo', 'Puerto Pechiche', 'San Juan'],
                        'Quevedo': ['Guayacán', 'Nicolás Infante Díaz', 'Quevedo', 'San Camilo', 'San Cristóbal', 'Siete de Octubre', 'Venus del Río', 'Viva Alfaro'],
                        'Urdaneta': ['Catarama', 'Ricaurte'],
                        'Ventanas': ['Los Ángeles', 'Ventanas', 'Zapotal'],
                        'Vinces': ['Antonio Sotomayor', 'Vinces'],
                        'Palenque': ['Palenque'],
                        'Buena Fé': ['Patricia Pilar', 'San Jacinto del Búa'],
                        'Valencia': ['Valencia'],
                        'Mocache': ['Mocache'],
                        'Quinsaloma': ['Quinsaloma']
                    }
                },
                manabi: {
                    cantones: ['Manta', 'Portoviejo', 'Bolívar', 'Chone', 'El Carmen', 'Flavio Alfaro', 'Jama', 'Jaramijó', 'Jipijapa', 'Junín', 'Montecristi', 'Paján', 'Pichincha', 'Rocafuerte', 'Santa Ana', 'Sucre', 'Tosagua', '24 de Mayo', 'Pedernales', 'Olmedo', 'Puerto López', 'San Vicente'],
                    parroquias: {
                        'Manta': ['Eloy Alfaro', 'Los Esteros', 'Manta', 'San Mateo', 'Santa Marianita', 'Tarqui'],
                        'Portoviejo': ['Abdón Calderón', 'Alhajuela', 'Colón', 'Crucita', 'Portoviejo', 'Pueblo Nuevo', 'Río Chico', 'San Plácido'],
                        'Bolívar': ['Calceta', 'Membrillo', 'Quiroga'],
                        'Chone': ['Boyacá', 'Canuto', 'Chibunga', 'Chone', 'Convento', 'Eloy Alfaro', 'Santa Rita'],
                        'El Carmen': ['El Carmen', 'San Pedro de Suma'],
                        'Flavio Alfaro': ['Flavio Alfaro', 'San Francisco de Novillo', 'Zapallo'],
                        'Jama': ['Jama'],
                        'Jaramijó': ['Jaramijó'],
                        'Jipijapa': ['América', 'Jipijapa', 'La Unión', 'Pedro Pablo Gómez', 'Puerto de Cayo'],
                        'Junín': ['Junín'],
                        'Montecristi': ['Aníbal San Andrés', 'Montecristi'],
                        'Paján': ['Campozano', 'Cascajal', 'Paján'],
                        'Pichincha': ['Pichincha'],
                        'Rocafuerte': ['Rocafuerte'],
                        'Santa Ana': ['Ayacucho', 'Honorato Vásquez', 'La Unión', 'Lodana', 'Santa Ana'],
                        'Sucre': ['Bahía de Caráquez', 'Charapotó', 'Leónidas Plaza', 'San Isidro'],
                        'Tosagua': ['Angel Pedro Giler', 'Bachillero', 'Tosagua'],
                        '24 de Mayo': ['Arq. Sixto Durán Ballén', 'Bellavista', 'Noboa', 'Sucre'],
                        'Pedernales': ['Atahualpa', 'Coaque', 'Pedernales'],
                        'Olmedo': ['Olmedo'],
                        'Puerto López': ['Machalilla', 'Puerto López', 'Salango'],
                        'San Vicente': ['Canoa', 'San Vicente']
                    }
                },
                moronaSantiago: {
                    cantones: ['Morona', 'Gualaquiza', 'Limón Indanza', 'Palora', 'Santiago', 'Sucúa', 'Huamboya', 'San Juan Bosco', 'Taisha', 'Logroño', 'Pablo Sexto', 'Sevilla Don Bosco'],
                    parroquias: {
                        'Morona': ['Alshi', 'Cuchaentza', 'Macas', 'Río Blanco', 'Sevilla Don Bosco', 'Sinaí', 'Zuñac'],
                        'Gualaquiza': ['Amazonas', 'Bermejos', 'Bomboiza', 'Chigüinda', 'El Rosario', 'Gualaquiza', 'Mercedes Molina', 'Nueva Tarqui', 'San Miguel'],
                        'Limón Indanza': ['General Leonidas Plaza Gutiérrez', 'Indanza', 'San Antonio', 'Yunganza'],
                        'Palora': ['16 de Agosto', 'Arapicos', 'Cumandá', 'Palora'],
                        'Santiago': ['Copal', 'Patuca', 'Santiago', 'Tayuza'],
                        'Sucúa': ['Asunción', 'Huambi', 'Sucúa'],
                        'Huamboya': ['Chiguaza', 'Huamboya'],
                        'San Juan Bosco': ['Pan de Azúcar', 'San Carlos de Limón', 'San Jacinto de Wakambeis', 'San Juan Bosco'],
                        'Taisha': ['Huasaga', 'Macuma', 'Pumpuentsa', 'Taisha', 'Tuutinentza'],
                        'Logroño': ['Logroño', 'Shimpis', 'Yaupi'],
                        'Pablo Sexto': ['Pablo Sexto'],
                        'Sevilla Don Bosco': ['Sevilla Don Bosco']
                    }
                },
                napo: {
                    cantones: ['Tena', 'Archidona', 'El Chaco', 'Quijos', 'Carlos Julio Arosemena Tola'],
                    parroquias: {
                        'Tena': ['Chonta Punta', 'Pano', 'Puerto Misahuallí', 'Puerto Napo', 'Tena'],
                        'Archidona': ['Archidona', 'Cotundo', 'Hatun Sumaku'],
                        'El Chaco': ['El Chaco', 'Gonzalo Díaz de Pineda', 'Linares', 'Oyacachi', 'Santa Rosa'],
                        'Quijos': ['Baeza', 'Cosanga', 'Cuyuja', 'Papallacta', 'San Francisco de Borja', 'Sumaco'],
                        'Carlos Julio Arosemena Tola': ['Carlos Julio Arosemena Tola']
                    }
                },
                orellana: {
                    cantones: ['Orellana', 'Aguarico', 'La Joya de los Sachas', 'Loreto'],
                    parroquias: {
                        'Orellana': ['Alejandro Labaka', 'Dayuma', 'El Edén', 'García Moreno', 'Inés Arango', 'Puerto Francisco de Orellana', 'San Luis de Armenia'],
                        'Aguarico': ['Nuevo Rocafuerte', 'Yasuní'],
                        'La Joya de los Sachas': ['Enokanqui', 'La Joya de los Sachas', 'Pompeya', 'San Sebastián del Coca'],
                        'Loreto': ['Ávila', 'Loreto', 'San Vicente de Huaticocha']
                    }
                },
                pastaza: {
                    cantones: ['Pastaza', 'Mera', 'Santa Clara', 'Arajuno'],
                    parroquias: {
                        'Pastaza': ['El Triunfo', 'Fátima', 'Mera', 'Montalvo', 'Puyo', 'Río Corrientes', 'Río Tigre', 'Teniente Hugo Ortiz'],
                        'Mera': ['Mera', 'Shell'],
                        'Santa Clara': ['Santa Clara'],
                        'Arajuno': ['Arajuno', 'Curaray']
                    }
                },
                pichincha: {
                    cantones: ['Quito', 'Cayambe', 'Mejía', 'Pedro Moncayo', 'Rumiñahui', 'San Miguel de los Bancos', 'Pedro Vicente Maldonado', 'Puerto Quito'],
                    parroquias: {
                        'Quito': ['Alangasí', 'Amaguaña', 'Atahualpa', 'Belisario Quevedo', 'Calacalí', 'Calderón', 'Carcelén', 'Centro Histórico', 'Chilibulo', 'Chillogallo', 'Chimbacalle', 'Cochapamba', 'Comité del Pueblo', 'Conocoto', 'Cotocollao', 'Cumbayá', 'El Condado', 'El Inca', 'Gualea', 'Guamaní', 'Guayllabamba', 'Iñaquito', 'Itchimbía', 'Jipijapa', 'Kennedy', 'La Argelia', 'La Ecuatoriana', 'La Ferroviaria', 'La Libertad', 'La Magdalena', 'La Mena', 'La Merced', 'Llano Chico', 'Lloa', 'Mariscal Sucre', 'Nanegal', 'Nanegalito', 'Nayón', 'Nono', 'Pacto', 'Pifo', 'Pintag', 'Pomasqui', 'Ponceano', 'Puéllaro', 'Puembo', 'Quito', 'Quitumbe', 'Rumipamba', 'San Antonio', 'San Bartolo', 'San José de Minas', 'San Juan', 'Solanda', 'Tababela', 'Tumbaco', 'Turubamba', 'Zámbiza'],
                        'Cayambe': ['Ascázubi', 'Cangahua', 'Cayambe', 'Olmedo', 'Otón', 'Santa Rosa de Cusubamba'],
                        'Mejía': ['Alóag', 'Aloasí', 'Cutuglahua', 'El Chaupi', 'Machachi', 'Manuel Cornejo Astorga', 'Tambillo', 'Uyumbicho'],
                        'Pedro Moncayo': ['Ayora', 'La Esperanza', 'Malchinguí', 'Tabacundo', 'Tocachi'],
                        'Rumiñahui': ['Cotogchoa', 'Rumipamba', 'Sangolquí'],
                        'San Miguel de los Bancos': ['Mindo', 'San Miguel de los Bancos'],
                        'Pedro Vicente Maldonado': ['Pedro Vicente Maldonado'],
                        'Puerto Quito': ['Puerto Quito']
                    }
                },
                santaElena: {
                    cantones: ['Santa Elena', 'La Libertad', 'Salinas'],
                    parroquias: {
                        'Santa Elena': ['Atahualpa', 'Chanduy', 'Colónche', 'Manglaralto', 'Santa Elena', 'Simón Bolívar'],
                        'La Libertad': ['La Libertad'],
                        'Salinas': ['Anconcito', 'Carlos Espinoza Larrea', 'José Luis Tamayo', 'Salinas']
                    }
                },
                santosDomingo: {
                    cantones: ['Santo Domingo', 'La Concordia'],
                    parroquias: {
                        'Santo Domingo': ['Abraham Calazacón', 'Alluriquín', 'Bombolí', 'Chiguilpe', 'Luz de América', 'Puerto Limón', 'Río Verde', 'San Jacinto del Búa', 'Santa María del Toachi', 'Santo Domingo de los Colorados', 'Valle Hermoso'],
                        'La Concordia': ['La Concordia', 'Monterrey', 'Plan de Baquerizo']
                    }
                },
                sucumbios: {
                    cantones: ['Lago Agrio', 'Cascales', 'Cuyabeno', 'Gonzalo Pizarro', 'Putumayo', 'Shushufindi', 'Sucumbíos'],
                    parroquias: {
                        'Lago Agrio': ['10 de Agosto', 'El Eno', 'Nueva Loja', 'Pacayacu', 'Santa Cecilia'],
                        'Cascales': ['El Dorado de Cascales', 'Santa Rosa de Sucumbíos', 'Sevilla'],
                        'Cuyabeno': ['Aguarico', 'Cuyabeno', 'Tarapoa'],
                        'Gonzalo Pizarro': ['Gonzalo Pizarro', 'Lumbaqui'],
                        'Putumayo': ['Palma Roja', 'Puerto El Carmen de Putumayo', 'Puerto Rodríguez'],
                        'Shushufindi': ['Limoncocha', 'Pañacocha', 'San Pedro de los Cofanes', 'San Roque', 'Shushufindi'],
                        'Sucumbíos': ['La Bonita', 'Rosa Florida', 'Santa Bárbara']
                    }
                },
                tungurahua: {
                    cantones: ['Ambato', 'Baños', 'Cevallos', 'Mocha', 'Patate', 'Quero', 'San Pedro de Pelileo', 'Santiago de Píllaro', 'Tisaleo'],
                    parroquias: {
                        'Ambato': ['Ambatillo', 'Atahualpa', 'Augusto N. Martínez', 'Constantino Fernández', 'Huachi Grande', 'Huachi Loreto', 'La Matriz', 'La Merced', 'La Península', 'Pishilata', 'San Bartolomé de Pinllo', 'Santa Rosa'],
                        'Baños': ['Baños', 'Lligua', 'Río Negro', 'Río Verde', 'Ulba'],
                        'Cevallos': ['Cevallos'],
                        'Mocha': ['Mocha', 'Pinguilí'],
                        'Patate': ['El Triunfo', 'Los Andes', 'Patate', 'Sucre'],
                        'Quero': ['Quero', 'Rumipamba', 'Yanayacu'],
                        'San Pedro de Pelileo': ['Chiquicha', 'El Rosario', 'García Moreno', 'Guambaló', 'Pelileo'],
                        'Santiago de Píllaro': ['Baquerizo Moreno', 'Emilio María Terán', 'Marcos Espinel', 'Píllaro', 'San José de Poaló'],
                        'Tisaleo': ['Tisaleo']
                    }
                },
                zamoraChinchipe: {
                    cantones: ['Zamora', 'Centinela del Cóndor', 'Chinchipe', 'El Pangui', 'Yacuambi', 'Yantzaza', 'Palanda', 'Paquisha', 'Nangaritza'],
                    parroquias: {
                        'Zamora': ['Cumbaratza', 'El Limón', 'Guadalupe', 'Imbana', 'Sabanilla', 'Timbara', 'Zamora'],
                        'Centinela del Cóndor': ['Zumbi'],
                        'Chinchipe': ['Chito', 'El Chorro', 'Pucapamba', 'Zumba'],
                        'El Pangui': ['El Pangui', 'Pachicutza', 'Tundayme'],
                        'Yacuambi': ['28 de Mayo', 'La Paz', 'Tutupali', 'Yacuambi'],
                        'Yantzaza': ['Chicaña', 'Los Encuentros', 'Yantzaza'],
                        'Palanda': ['El Porvenir del Carmen', 'Palanda', 'San Francisco del Vergel'],
                        'Paquisha': ['Paquisha'],
                        'Nangaritza': ['Guayzimi', 'Nangaritza', 'Zurmi']
                    }
                }
            };

            // Función para cargar cantones según la provincia seleccionada
            function cargarCantones() {
                const provinciaSeleccionada = document.getElementById('provincia').value;
                const cantonSelect = document.getElementById('canton');

                // Limpiar opciones actuales
                cantonSelect.innerHTML = '<option value="" disabled selected>Seleccione cantón</option>';
                document.getElementById('parroquia').innerHTML = '<option value="" disabled selected>Seleccione parroquia</option>';

                // Si hay una provincia seleccionada y existe en nuestros datos
                if (provinciaSeleccionada && ubicaciones[provinciaSeleccionada]) {
                    // Agregar nuevas opciones de cantones
                    ubicaciones[provinciaSeleccionada].cantones.forEach(canton => {
                        const option = document.createElement('option');
                        option.value = canton.toLowerCase().replace(/\s+/g, '');
                        option.textContent = canton;
                        cantonSelect.appendChild(option);
                    });
                }
            }

            // Función para cargar parroquias según el cantón seleccionado
            function cargarParroquias() {
                const provinciaSeleccionada = document.getElementById('provincia').value;
                const cantonSeleccionado = document.getElementById('canton').options[document.getElementById('canton').selectedIndex].text;
                const parroquiaSelect = document.getElementById('parroquia');

                // Limpiar opciones actuales
                parroquiaSelect.innerHTML = '<option value="" disabled selected>Seleccione parroquia</option>';

                // Si hay un cantón seleccionado y existe en nuestros datos
                if (provinciaSeleccionada && cantonSeleccionado &&
                    ubicaciones[provinciaSeleccionada] &&
                    ubicaciones[provinciaSeleccionada].parroquias[cantonSeleccionado]) {

                    // Agregar nuevas opciones de parroquias
                    ubicaciones[provinciaSeleccionada].parroquias[cantonSeleccionado].forEach(parroquia => {
                        const option = document.createElement('option');
                        option.value = parroquia.toLowerCase().replace(/\s+/g, '');
                        option.textContent = parroquia;
                        parroquiaSelect.appendChild(option);
                    });
                }
            }

            // Asignar eventos a los selectores
            document.getElementById('provincia').addEventListener('change', cargarCantones);
            document.getElementById('canton').addEventListener('change', cargarParroquias);

            // Manejar el envío del formulario
            document.getElementById('userForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('../controllers/UsuariosController.php?action=crear', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Mostrar mensaje de éxito usando la función global
                        showAlert(data.message || 'Usuario creado exitosamente', 'success');
                        
                        // Limpiar formulario y redirigir después de 2 segundos
                        setTimeout(() => {
                            window.location.href = 'Usuarios.php';
                        }, 2000);
                    } else {
                        // Mostrar mensaje de error usando la función global
                        showAlert(data.error || data.message || 'Error al crear el usuario', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error de conexión. Intente nuevamente.', 'error');
                });
            });

            // Manejar el botón de cancelar
            document.querySelector('.btn-outline').addEventListener('click', function() {
                if (confirm('¿Está seguro que desea cancelar? Los datos no guardados se perderán.')) {
                    // Redirigir a la página anterior o a la lista de usuarios
                    // window.location.href = 'listado-usuarios.html';
                    // O simplemente limpiar el formulario
                    window.location.href = 'Usuarios.php';
                    document.getElementById('userForm').reset();
                }
            });
        });
    </script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
