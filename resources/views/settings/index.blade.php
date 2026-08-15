@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-0"><i class="bi bi-gear-fill me-2"></i>Configuración</h2>
                    <p class="text-muted mb-0">Personaliza la identidad y región de tu negocio</p>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <h5 class="fw-bold text-primary mb-3">Datos de la Empresa</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nombre del Restaurante</label>
                                <input type="text" name="company_name" class="form-control" value="{{ $settings['company_name'] ?? '' }}" placeholder="Ej: Restaurante Vito" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Teléfono / Pedidos</label>
                                <input type="text" name="company_phone" class="form-control" value="{{ $settings['company_phone'] ?? '' }}" placeholder="Ej: 999-888-777">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Dirección</label>
                                <input type="text" name="company_address" class="form-control" value="{{ $settings['company_address'] ?? '' }}" placeholder="Ej: Av. Principal 123, Ica">
                            </div>
                        </div>

                        <hr class="text-muted opacity-25">

                        <h5 class="fw-bold text-primary mb-3">Región y Sistema</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><i class="bi bi-clock"></i> Zona Horaria</label>
                                <select name="timezone" class="form-select bg-light border-primary">
                                    @foreach($timezones as $tz => $label)
                                        <option value="{{ $tz }}" {{ ($settings['timezone'] ?? 'America/Lima') == $tz ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Hora actual del sistema: <strong>{{ \Carbon\Carbon::now()->format('H:i:s') }}</strong></small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">Moneda</label>
                                <select name="currency_symbol" class="form-select">
                                    <option value="S/" {{ ($settings['currency_symbol'] ?? '') == 'S/' ? 'selected' : '' }}>S/ (Soles)</option>
                                    <option value="$" {{ ($settings['currency_symbol'] ?? '') == '$' ? 'selected' : '' }}>$ (Dólares)</option>
                                    <option value="€" {{ ($settings['currency_symbol'] ?? '') == '€' ? 'selected' : '' }}>€ (Euros)</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Mensaje Pie de Ticket</label>
                                <input type="text" name="ticket_footer" class="form-control" value="{{ $settings['ticket_footer'] ?? '¡Gracias por su visita!' }}">
                            </div>
                        </div>

                        <hr class="text-muted opacity-25">

                        <h5 class="fw-bold text-primary mb-3">Logotipo</h5>
                        <div class="row align-items-center mb-4">
                            <div class="col-md-8">
                                <label class="form-label">Subir Logo (Ticket y Sistema)</label>
                                <input type="file" name="company_logo" class="form-control" accept="image/*">
                            </div>
                            <div class="col-md-4 text-center">
                                @if(isset($settings['company_logo']) && $settings['company_logo'])
                                    <img src="{{ asset('storage/'.$settings['company_logo']) }}" class="img-thumbnail" style="max-height: 80px;">
                                @else
                                    <div class="p-3 border rounded bg-light text-muted"><i class="bi bi-image fs-1"></i></div>
                                @endif
                            </div>
                        </div>

                        <hr class="text-muted opacity-25">

                        {{-- ═══════════════════════════════════════════════════════════════ --}}
                        {{--    FACTURACIÓN ELECTRÓNICA — SUNAT (PERÚ)                       --}}
                        {{-- ═══════════════════════════════════════════════════════════════ --}}
                        <h5 class="fw-bold text-danger mb-3">
                            <i class="bi bi-receipt-cutoff me-2"></i>Facturación Electrónica · SUNAT
                        </h5>

                        @php
                            $ambiente   = $settings['sunat_environment'] ?? 'beta';
                            $tieneCert  = !empty($settings['sunat_cert_path']);
                        @endphp

                        <div class="alert {{ $ambiente === 'produccion' ? 'alert-danger' : 'alert-warning' }} py-2 mb-3">
                            <strong>Ambiente actual:</strong>
                            {{ $ambiente === 'produccion' ? 'PRODUCCIÓN (emisión real)' : 'BETA (pruebas)' }}
                            @if(!$tieneCert)
                                · <span class="badge bg-secondary">Usando certificado demo</span>
                            @endif
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">RUC del emisor <span class="text-danger">*</span></label>
                                <input type="text" name="sunat_ruc" class="form-control"
                                       value="{{ $settings['sunat_ruc'] ?? '' }}"
                                       maxlength="11" pattern="\d{11}" placeholder="20000000001">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Razón social <span class="text-danger">*</span></label>
                                <input type="text" name="sunat_razon_social" class="form-control"
                                       value="{{ $settings['sunat_razon_social'] ?? '' }}"
                                       placeholder="MI EMPRESA SAC">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Nombre comercial</label>
                                <input type="text" name="sunat_nombre_comercial" class="form-control"
                                       value="{{ $settings['sunat_nombre_comercial'] ?? '' }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold">Dirección fiscal</label>
                                <input type="text" name="sunat_direccion_fiscal" class="form-control"
                                       value="{{ $settings['sunat_direccion_fiscal'] ?? '' }}"
                                       placeholder="AV. PRINCIPAL 123">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-bold">Ubigeo</label>
                                <input type="text" name="sunat_ubigeo" class="form-control"
                                       value="{{ $settings['sunat_ubigeo'] ?? '150101' }}"
                                       maxlength="6" placeholder="150101">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Departamento</label>
                                <input type="text" name="sunat_departamento" class="form-control"
                                       value="{{ $settings['sunat_departamento'] ?? 'LIMA' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Provincia</label>
                                <input type="text" name="sunat_provincia" class="form-control"
                                       value="{{ $settings['sunat_provincia'] ?? 'LIMA' }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold">Distrito</label>
                                <input type="text" name="sunat_distrito" class="form-control"
                                       value="{{ $settings['sunat_distrito'] ?? 'LIMA' }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold">Urbanización</label>
                                <input type="text" name="sunat_urbanizacion" class="form-control"
                                       value="{{ $settings['sunat_urbanizacion'] ?? '-' }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Ambiente <span class="text-danger">*</span></label>
                                <select name="sunat_environment" class="form-select fw-bold">
                                    <option value="beta" {{ $ambiente === 'beta' ? 'selected' : '' }}>
                                        BETA (Pruebas)
                                    </option>
                                    <option value="produccion" {{ $ambiente === 'produccion' ? 'selected' : '' }}>
                                        PRODUCCIÓN (Real)
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">IGV (%)</label>
                                <input type="number" step="0.01" name="sunat_igv_rate" class="form-control"
                                       value="{{ $settings['sunat_igv_rate'] ?? '18' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Usuario SOL</label>
                                <input type="text" name="sunat_sol_user" class="form-control"
                                       value="{{ $settings['sunat_sol_user'] ?? 'MODDATOS' }}">
                                <small class="text-muted">En BETA: <code>MODDATOS</code></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Clave SOL</label>
                                <input type="password" name="sunat_sol_pass" class="form-control"
                                       value="{{ $settings['sunat_sol_pass'] ?? '' }}"
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-shield-lock"></i> Certificado digital (.pfx)
                                </label>
                                <input type="file" name="sunat_cert_file" class="form-control" accept=".pfx,.p12">
                                @if($tieneCert)
                                    <small class="text-success">
                                        <i class="bi bi-check-circle"></i>
                                        Cargado: <code>{{ $settings['sunat_cert_path'] }}</code>
                                    </small>
                                @else
                                    <small class="text-warning">
                                        Sin certificado real. Para BETA usa el demo
                                        (<code>php artisan sunat:cert:demo</code>).
                                        Para producción sube tu <code>.pfx</code> oficial.
                                    </small>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Contraseña del .pfx</label>
                                <input type="password" name="sunat_cert_password" class="form-control"
                                       value="{{ $settings['sunat_cert_password'] ?? '' }}"
                                       placeholder="(opcional, depende del cert)">
                            </div>
                        </div>

                        <div class="mt-5 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-5 fw-bold shadow">
                                <i class="bi bi-save me-2"></i> Guardar Configuración
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection