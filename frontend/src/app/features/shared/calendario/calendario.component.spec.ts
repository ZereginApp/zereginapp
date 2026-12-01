import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { Calendario } from './calendario.component';
import { CabeceraSeccionComponente } from '../cabecera-seccion-componente/cabecera-seccion-componente.component';



describe('Calendario', () => {
  let component: Calendario;
  let fixture: ComponentFixture<Calendario>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Calendario, 
        CabeceraSeccionComponente
      ],
      providers: [
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Calendario);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
