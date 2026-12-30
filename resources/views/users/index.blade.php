@extends('layouts.app')

@section('content')
<script>
    window.usersData = @json($users);
    window.rolesData = @json($roles->pluck('name'));
    window.permissionsData = @json($permissions->pluck('name'));
    window.sedesData = @json($sedes);
    window.empresasData = @json($companies);
    window.currentEmpresaId = @json(\App\Support\CurrentSede::model()?->empresa_id);
    window.currentEmpresaName = @json(\App\Support\CurrentSede::model()?->empresa?->name);
    window.operationalAreasData = @json($operationalAreas);
</script>

<div class="container-fluid py-4" x-data="userManagement()">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">Personal del Centro</h2>
            <p class="text-muted mb-0">Aquí solo se gestiona la búsqueda/listado del personal. Roles y permisos están en su vista separada.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('users.permissions-manager') }}" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm">
                <i class="bi bi-sliders me-2"></i>Gestión de roles y permisos
            </a>
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" @click="openModal()">
                <i class="bi bi-person-plus-fill me-2"></i> Registrar Personal
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control border-start-0 shadow-none"
                       placeholder="Buscar por nombre, usuario, colegiatura..."
                       x-model="search" @input="page = 1">
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-muted small fw-bold">
                    <tr>
                        <th class="ps-4">PERSONAL</th>
                        <th>COLEGIATURA / RNE</th>
                        <th>ROLES Y PERMISOS</th>
                        <th>SEDES</th>
                        <th class="text-end pe-4">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="user in paginatedUsers" :key="user.id">
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle me-3 text-white d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                         :style="`background: linear-gradient(45deg, #1a2a6c, #2a4858); width: 40px; height: 40px; border-radius: 50%;`"
                                         x-text="user.name[0]">
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" x-text="user.name"></div>
                                        <div class="small text-muted" x-text="'@' + user.username"></div>
                                        <div class="small text-muted" x-text="'DNI: ' + (user.dni || '---')"></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-dark fw-bold small" x-text="user.license_number || '---'"></div>
                                <div class="extra-small text-muted" x-text="'RNE: ' + (user.specialty_number || '---')"></div>
                            </td>
                            <td>
                                <div class="mb-1">
                                    <template x-for="role in (user.roles || [])" :key="`r-${user.id}-${role.name}`">
                                        <span class="badge rounded-pill bg-primary-subtle text-primary me-1" x-text="role.name"></span>
                                    </template>
                                </div>
                                <div>
                                    <template x-for="permission in (user.permissions || []).slice(0, 3)" :key="`p-${user.id}-${permission.name}`">
                                        <span class="badge rounded-pill bg-success-subtle text-success me-1" x-text="permission.name"></span>
                                    </template>
                                    <span class="small text-muted" x-show="(user.permissions || []).length > 3" x-text="`+${(user.permissions || []).length - 3} más`"></span>
                                </div>
                            </td>
                            <td>
                                <template x-for="sede in (user.sedes || [])" :key="`s-${user.id}-${sede.id}`">
                                    <span class="badge rounded-pill bg-warning-subtle text-dark me-1" x-text="sede.name"></span>
                                </template>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-primary border-0" @click="openModal(user)">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white border-0 py-3" x-show="totalPages > 1">
            <div class="d-flex justify-content-center align-items-center gap-3">
                <button class="btn btn-sm btn-info rounded-pill px-3" @click="page--" :disabled="page === 1">Anterior</button>
                <span class="text-muted small">Página <strong x-text="page"></strong> de <strong x-text="totalPages"></strong></span>
                <button class="btn btn-sm btn-info rounded-pill px-3" @click="page++" :disabled="page === totalPages">Siguiente</button>
            </div>
        </div>
    </div>

    @include('users.modals.form')
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('userManagement', () => ({
            search: '',
            users: window.usersData || [],
            rolesCatalog: window.rolesData || [],
            permissionsCatalog: window.permissionsData || [],
            sedesCatalog: window.sedesData || [],
            companiesCatalog: window.empresasData || [],
            currentEmpresaId: window.currentEmpresaId ? String(window.currentEmpresaId) : '',
            currentEmpresaName: window.currentEmpresaName || '',
            operationalAreasCatalog: window.operationalAreasData || [],
            page: 1,
            perPage: 10,
            currentUser: {},

            normalize(text) {
                return text ? text.toString().normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase() : '';
            },

            get filteredUsers() {
                const q = this.normalize(this.search);
                return this.users.filter(u =>
                    this.normalize(u.name).includes(q) ||
                    this.normalize(u.username).includes(q) ||
                    this.normalize(u.dni).includes(q) ||
                    this.normalize(u.license_number).includes(q)
                );
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredUsers.length / this.perPage));
            },

            get paginatedUsers() {
                const start = (this.page - 1) * this.perPage;
                const end = start + this.perPage;
                return this.filteredUsers.slice(start, end);
            },

            get filteredOperationalAreas() {
                const selectedSedes = new Set((this.currentUser.sedes_selected || []).map(id => String(id)));

                if (selectedSedes.size === 0) {
                    return this.operationalAreasCatalog;
                }

                return this.operationalAreasCatalog.filter(area => selectedSedes.has(String(area.sede_id)));
            },

            get filteredSedes() {
                const empresaId = String(this.currentUser.empresa_id || '');
                return empresaId
                    ? this.sedesCatalog.filter(sede => String(sede.empresa_id) === empresaId)
                    : this.sedesCatalog;
            },

            syncCompanyAssignments() {
                const allowedSedes = new Set(this.filteredSedes.map(sede => String(sede.id)));
                this.currentUser.sedes_selected = (this.currentUser.sedes_selected || []).filter(id => allowedSedes.has(String(id)));
                this.syncOperationalAreasWithSedes();
            },

            syncOperationalAreasWithSedes() {
                const allowedAreaIds = new Set(this.filteredOperationalAreas.map(area => String(area.id)));
                this.currentUser.operational_areas_selected = (this.currentUser.operational_areas_selected || [])
                    .filter(areaId => allowedAreaIds.has(String(areaId)));
            },

            openModal(user = null) {
                this.currentUser = user
                    ? {
                        ...user,
                        roles_selected: (user.roles || []).map(r => r.name),
                        permissions_selected: (user.permissions || []).map(p => p.name),
                        sedes_selected: (user.sedes || []).map(s => String(s.id)),
                        operational_areas_selected: (user.operational_areas || []).map(a => String(a.id)),
                    }
                    : { id: null, empresa_id: this.currentEmpresaId, name: '', username: '', email: '', dni: '', profession: '', license_number: '', specialty_number: '', digital_seal_path: null, roles_selected: [], permissions_selected: [], sedes_selected: [], operational_areas_selected: [] };

                this.currentUser.empresa_id = this.currentUser.empresa_id ? String(this.currentUser.empresa_id) : '';
                this.syncCompanyAssignments();
                this.syncOperationalAreasWithSedes();

                const modal = window.bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal'));
                modal.show();
            },
        }));
    });
</script>
@endsection
