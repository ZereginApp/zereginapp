import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ListaTareas } from './lista-tareas.component';

import { CabeceraSeccionComponente } from '../../cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('ListaTareas', () => {
  let component: ListaTareas;
  let fixture: ComponentFixture<ListaTareas>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        ListaTareas,
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ListaTareas);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
