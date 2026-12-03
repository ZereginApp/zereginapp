import { ComponentFixture, TestBed } from '@angular/core/testing';

import { TarjetaParticipante } from './tarjeta-participante.component';

describe('TarjetaParticipante', () => {
  let component: TarjetaParticipante;
  let fixture: ComponentFixture<TarjetaParticipante>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [TarjetaParticipante]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TarjetaParticipante);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
