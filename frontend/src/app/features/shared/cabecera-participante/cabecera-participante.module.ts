import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';

import { CabeceraParticipante } from './cabecera-participante.component';

@NgModule({
  declarations: [
    CabeceraParticipante
  ],
  imports: [
    CommonModule
  ],
  exports: [
    CabeceraParticipante
  ]
})
export class CabeceraParticipanteModule { }
