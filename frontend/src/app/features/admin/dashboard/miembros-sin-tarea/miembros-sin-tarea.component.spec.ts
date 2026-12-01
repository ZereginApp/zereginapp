import { ComponentFixture, TestBed } from '@angular/core/testing';

import { MiembrosSinTarea } from './miembros-sin-tarea.component';

describe('MiembrosSinTarea', () => {
  let component: MiembrosSinTarea;
  let fixture: ComponentFixture<MiembrosSinTarea>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [MiembrosSinTarea]
    })
    .compileComponents();

    fixture = TestBed.createComponent(MiembrosSinTarea);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
