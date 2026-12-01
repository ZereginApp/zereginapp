import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraTarea } from './cabecera-tarea.component';

describe('CabeceraTarea', () => {
  let component: CabeceraTarea;
  let fixture: ComponentFixture<CabeceraTarea>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CabeceraTarea]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CabeceraTarea);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
