import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraTabla } from './cabecera-tabla.component';

describe('CabeceraTabla', () => {
  let component: CabeceraTabla;
  let fixture: ComponentFixture<CabeceraTabla>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CabeceraTabla]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CabeceraTabla);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
