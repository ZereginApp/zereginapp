import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CambiarContrasenaModal } from './cambiar-contrasena-modal.component';

describe('CambiarContrasenaModal', () => {
  let component: CambiarContrasenaModal;
  let fixture: ComponentFixture<CambiarContrasenaModal>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CambiarContrasenaModal]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CambiarContrasenaModal);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
