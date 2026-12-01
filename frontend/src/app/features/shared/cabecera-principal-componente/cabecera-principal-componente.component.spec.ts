import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraPrincipalComponente } from './cabecera-principal-componente.component';

describe('CabeceraPrincipalComponente', () => {
  let component: CabeceraPrincipalComponente;
  let fixture: ComponentFixture<CabeceraPrincipalComponente>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CabeceraPrincipalComponente]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CabeceraPrincipalComponente);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
