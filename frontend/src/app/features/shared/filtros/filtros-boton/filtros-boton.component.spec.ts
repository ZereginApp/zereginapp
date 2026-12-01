import { ComponentFixture, TestBed } from '@angular/core/testing';

import { FiltrosBoton } from './filtros-boton.component';

describe('FiltrosBoton', () => {
  let component: FiltrosBoton;
  let fixture: ComponentFixture<FiltrosBoton>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [FiltrosBoton]
    })
    .compileComponents();

    fixture = TestBed.createComponent(FiltrosBoton);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
