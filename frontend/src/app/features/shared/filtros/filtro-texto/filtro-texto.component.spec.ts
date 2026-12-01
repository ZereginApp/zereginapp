import { ComponentFixture, TestBed } from '@angular/core/testing';

import { FiltroTexto } from './filtro-texto.component';

describe('FiltroTexto', () => {
  let component: FiltroTexto;
  let fixture: ComponentFixture<FiltroTexto>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [FiltroTexto]
    })
    .compileComponents();

    fixture = TestBed.createComponent(FiltroTexto);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
