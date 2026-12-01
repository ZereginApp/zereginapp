import { ComponentFixture, TestBed } from '@angular/core/testing';

import { TarjetaGrafico } from './tarjeta-grafico.component';

describe('TarjetaGrafico', () => {
  let component: TarjetaGrafico;
  let fixture: ComponentFixture<TarjetaGrafico>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [TarjetaGrafico]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TarjetaGrafico);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
