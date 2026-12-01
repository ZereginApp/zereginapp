import { ComponentFixture, TestBed } from '@angular/core/testing';

import { NotificacionPush } from './notificacion-push.component';

describe('NotificacionPush', () => {
  let component: NotificacionPush;
  let fixture: ComponentFixture<NotificacionPush>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [NotificacionPush]
    })
    .compileComponents();

    fixture = TestBed.createComponent(NotificacionPush);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
