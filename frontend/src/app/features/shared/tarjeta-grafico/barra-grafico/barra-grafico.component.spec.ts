import { ComponentFixture, TestBed } from '@angular/core/testing';

import { BarraGrafico } from './barra-grafico.component';

describe('BarraGrafico', () => {
  let component: BarraGrafico;
  let fixture: ComponentFixture<BarraGrafico>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [BarraGrafico]
    })
    .compileComponents();

    fixture = TestBed.createComponent(BarraGrafico);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
