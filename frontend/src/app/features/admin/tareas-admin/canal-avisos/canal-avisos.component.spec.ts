import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CanalAvisos } from './canal-avisos.component';

describe('CanalAvisos', () => {
  let component: CanalAvisos;
  let fixture: ComponentFixture<CanalAvisos>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CanalAvisos]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CanalAvisos);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
