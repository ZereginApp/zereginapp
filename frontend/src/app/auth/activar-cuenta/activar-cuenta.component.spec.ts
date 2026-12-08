import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RouterModule } from '@angular/router';

import { ActivarCuenta } from './activar-cuenta.component';

import { CabeceraParticipante } from '../../features/shared/cabecera-participante/cabecera-participante.component';

describe('ActivarCuenta', () => {
  let component: ActivarCuenta;
  let fixture: ComponentFixture<ActivarCuenta>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        ActivarCuenta,
        CabeceraParticipante
      ], 
      imports: [
        RouterModule.forRoot([])
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ActivarCuenta);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
