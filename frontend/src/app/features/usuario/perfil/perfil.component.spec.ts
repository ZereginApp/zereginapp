import { ComponentFixture, TestBed } from '@angular/core/testing';

import { Perfil } from './perfil.component';

// Componentes compartidos utilizados por Perfil
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraParticipante } from '../../../features/shared/cabecera-participante/cabecera-participante.component';
import { FichaCuadrilla } from '../../../features/usuario/perfil/ficha-cuadrilla/ficha-cuadrilla.component';
import { AjustesPerfil } from '../../../features/usuario/perfil/ajustes-perfil/ajustes-perfil.component';

describe('Perfil', () => {
  let component: Perfil;
  let fixture: ComponentFixture<Perfil>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Perfil,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        CabeceraParticipante,
        FichaCuadrilla,
        AjustesPerfil
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Perfil);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
