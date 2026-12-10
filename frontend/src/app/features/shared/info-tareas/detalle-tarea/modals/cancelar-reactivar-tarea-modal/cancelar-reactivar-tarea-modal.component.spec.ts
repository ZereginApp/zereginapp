import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';
import { CancelarReactivarTareaModal } from './cancelar-reactivar-tarea-modal.component';
import { CabeceraSeccionComponente } from '../../../../cabecera-seccion-componente/cabecera-seccion-componente.component';
import { TarjetaAsignarTarea } from '../../../../../admin/participantes/modals/asignar-tarea-modal/tarjeta-asignar-tarea/tarjeta-asignar-tarea.component';

import { Tarea } from '../../../../../../models/tarea.model';

describe('CancelarReactivarTareaModal', () => {
  let component: CancelarReactivarTareaModal;
  let fixture: ComponentFixture<CancelarReactivarTareaModal>;

  // Tarea de prueba para proporcionar los datos que necesita la tarjeta.
  const tareaDePrueba: Tarea = {
    id: "BST-T-0004",
    nombre: "Reparto de bebida en txosna",
    descripcionCorta: "Servicio de tardeo y reposición",
    descripcionLarga: 
    ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
      ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
      ● En el turno habrá una persona veterana encargada del control del dinero.
    `,
    categoria: "Servicio de bebidas",
    imagen: 5,
    fecha: new Date(2026, 7, 5),
    horaInicio: "18:00",
    horaFin: "21:30",
    ubicacion: "Txosna de Basatiak",
    instrucciones: 
    ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
      ● El horario de quedada es 15 minutos antes del inicio del evento
      ● La persona encargada repartirá el trabajo según asistencia
    `,
    plazasOcupadas: 4,
    plazasMinimas: 2,
    plazasMaximas: 6,
    estado: "DISPONIBLE",
    responsable: "BST-P-0004",
    antiguedad_min: 2,
    requisito_categoria: "Blusa/Neska",
    plazoInscripcion: new Date(2026, 7, 3, 18, 30),
    plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
    listaEsperaPosible: true,
    listaEspera: 0
  };  

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FormsModule], 
      declarations: [
        CancelarReactivarTareaModal,
        CabeceraSeccionComponente,
        TarjetaAsignarTarea
      ]
    })
    .compileComponents();

  fixture = TestBed.createComponent(CancelarReactivarTareaModal);
  component = fixture.componentInstance;

  fixture.componentRef.setInput('tarea', tareaDePrueba);

  fixture.detectChanges();
  await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
