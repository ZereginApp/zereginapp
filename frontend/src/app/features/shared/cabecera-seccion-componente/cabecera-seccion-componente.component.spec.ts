import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraSeccionComponente } from './cabecera-seccion-componente.component';

describe('CabeceraSeccionComponente', () => {
  let component: CabeceraSeccionComponente;
  let fixture: ComponentFixture<CabeceraSeccionComponente>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CabeceraSeccionComponente]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CabeceraSeccionComponente);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
