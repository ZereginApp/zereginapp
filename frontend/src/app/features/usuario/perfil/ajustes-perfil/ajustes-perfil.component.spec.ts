import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AjustesPerfil } from './ajustes-perfil.component';
import { CabeceraSeccionComponente } from '../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('AjustesPerfil', () => {
  let component: AjustesPerfil;
  let fixture: ComponentFixture<AjustesPerfil>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        AjustesPerfil,
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(AjustesPerfil);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
