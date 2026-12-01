import { ComponentFixture, TestBed } from '@angular/core/testing';

import { PieTabla } from './pie-tabla.component';

describe('PieTabla', () => {
  let component: PieTabla;
  let fixture: ComponentFixture<PieTabla>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [PieTabla]
    })
    .compileComponents();

    fixture = TestBed.createComponent(PieTabla);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
