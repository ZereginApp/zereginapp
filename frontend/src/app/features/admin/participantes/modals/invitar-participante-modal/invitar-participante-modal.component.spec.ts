import { ComponentFixture, TestBed } from '@angular/core/testing';

import { InvitarParticipanteModal } from './invitar-participante-modal.component';

describe('InvitarParticipanteModal', () => {
  let component: InvitarParticipanteModal;
  let fixture: ComponentFixture<InvitarParticipanteModal>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [InvitarParticipanteModal]
    })
    .compileComponents();

    fixture = TestBed.createComponent(InvitarParticipanteModal);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
