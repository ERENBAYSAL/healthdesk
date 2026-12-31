<?php

return [
    'dynamic' => [
        'last_payment_date' => 'Su último pago fue el :date.',
        'last_payment_date_none' => 'Aún no tiene pagos registrados.',
        'appointment_history' => 'Sus citas recientes:
:list',
        'appointment_history_none' => 'Aún no tiene citas.',
        'last_prescription' => 'Su última receta (:date): :items',
        'last_prescription_none' => 'No tiene recetas.',
        'last_lab_result' => 'Su último resultado de laboratorio: :test — :result (:date)',
        'last_lab_result_none' => 'No tiene resultados de laboratorio.',
        'total_paid' => 'Hasta ahora ha pagado un total de :amount ₺.',
        'my_doctors' => 'Médicos con los que ha tenido citas: :list',
        'my_doctors_none' => 'Aún no ha tenido citas con ningún médico.',
        'week_appointments' => 'Tiene :count citas esta semana.',
        'total_patients' => 'Ha atendido a :count pacientes distintos en total.',
        'completion_rate' => 'El :rate% de sus citas se ha completado.',
        'monthly_revenue' => 'Ingresos totales de este mes: :amount ₺.',
        'top_doctor' => 'Médico más solicitado: Dr. :name (:count citas).',
        'top_doctor_none' => 'Todavía no hay suficientes datos de citas.',
        'new_patients_week' => 'Esta semana se registraron :count pacientes nuevos.',
        'next_appointment' => 'Su próxima cita es el :date a las :time con Dr. :doctor.',
        'next_appointment_none' => 'No tiene próximas citas.',
        'appointment_count' => 'Tiene un total de :count citas.',
        'pending_invoice' => 'Tiene :count facturas sin pagar. Para pagar, use el botón "Pagar" junto a la visita correspondiente en la pestaña "Mis visitas anteriores".',
        'pending_invoice_none' => 'No tiene facturas sin pagar.',
        'today_appointments' => 'Hoy tiene :count citas.',
        'next_appointment_doctor' => 'Su próxima cita es el :date a las :time con el paciente :patient.',
        'system_overview' => 'Actualmente el sistema tiene :patients pacientes, :doctors médicos y :pending citas pendientes.',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'when did i last pay',
            1 => 'my last payment date',
            2 => 'when did i pay',
        ],
        'appointment_history' => [
            0 => 'appointment history',
            1 => 'past appointments',
            2 => 'previous appointments',
        ],
        'last_prescription' => [
            0 => 'last prescription',
            1 => 'most recent prescription',
            2 => 'latest prescription',
        ],
        'last_lab_result' => [
            0 => 'last lab result',
            1 => 'most recent lab result',
            2 => 'latest test result',
        ],
        'total_paid' => [
            0 => 'how much have i paid',
            1 => 'total paid',
            2 => 'total payments',
        ],
        'my_doctors' => [
            0 => 'which doctors have i seen',
            1 => 'my doctors',
        ],
        'week_appointments' => [
            0 => 'appointments this week',
            1 => 'weekly appointment count',
        ],
        'total_patients' => [
            0 => 'how many patients have i seen',
            1 => 'total patient count',
        ],
        'completion_rate' => [
            0 => 'my completion rate',
            1 => 'appointment completion percentage',
        ],
        'monthly_revenue' => [
            0 => 'revenue this month',
            1 => 'monthly revenue',
            2 => 'earnings this month',
        ],
        'top_doctor' => [
            0 => 'most popular doctor',
            1 => 'most booked doctor',
        ],
        'new_patients_week' => [
            0 => 'new patients this week',
            1 => 'new registrations this week',
        ],
        'next_appointment' => [
            0 => 'next appointment',
            1 => 'when is my appointment',
            2 => 'upcoming appointment',
        ],
        'appointment_count' => [
            0 => 'how many appointments',
            1 => 'appointment count',
            2 => 'total appointments',
        ],
        'pending_invoice' => [
            0 => 'unpaid invoice',
            1 => 'do i owe',
            2 => 'outstanding bill',
        ],
        'today_appointments' => [
            0 => 'appointments today',
            1 => 'how many patients today',
            2 => 'today\'s schedule',
        ],
        'next_appointment_doctor' => [
            0 => 'next patient',
            1 => 'who is next',
            2 => 'next appointment',
        ],
        'system_overview' => [
            0 => 'how many patients',
            1 => 'system overview',
            2 => 'how many doctors',
        ],
    ],
    'title' => 'Asistente de HealthDesk',
    'placeholder' => 'Escriba una pregunta...',
    'greeting' => '¡Hola! Puedo responder preguntas sobre citas, recetas, resultados de laboratorio, agendas de los médicos, tareas de administración y más.',
    'fallback' => 'No he encontrado una respuesta directa a eso. Pruebe a preguntar sobre citas, recetas, resultados de laboratorio, contraseña, facturas, perfil de salud, idioma, agenda del médico o tareas de administración.',
    'send' => 'Send',
    'typing' => 'Typing...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'book appointment',
                1 => 'how to book',
                2 => 'make an appointment',
                3 => 'new appointment',
                4 => 'pedir cita',
                5 => 'pedir una cita',
                6 => 'reservar una cita',
                7 => 'nueva cita',
            ],
            'answer' => 'Para pedir cita, siga estos pasos:
1. Haga clic en "Reservar Cita" en el menú de la izquierda.
2. Elija primero una especialidad.
3. Elija uno de los médicos de esa especialidad.
4. Seleccione un día y luego una hora. En cualquier paso puede volver al anterior con "Atrás".
5. Confirme con el botón "Reservar Cita".
Su cita se confirma automáticamente al reservarla y aparece en su panel como "Confirmada".',
        ],
        1 => [
            'keywords' => [
                0 => 'cancel appointment',
                1 => 'cancel',
                2 => 'cancelar cita',
                3 => 'cancelar mi cita',
                4 => 'anular cita',
            ],
            'answer' => 'Para cancelar una cita:
1. Vaya a su panel.
2. Busque la tarjeta de la cita que quiere cancelar.
3. Haga clic en «Cancelar cita» en esa tarjeta.
La cancelación se aplica de inmediato y se avisa a su médico. Las citas completadas no se pueden cancelar.',
        ],
        2 => [
            'keywords' => [
                0 => 'appointment status',
                1 => 'what does pending mean',
                2 => 'what does confirmed mean',
                3 => 'status meaning',
                4 => 'estado de la cita',
                5 => 'estado de mi cita',
                6 => 'qué significa pendiente',
                7 => 'qué significa confirmada',
            ],
            'answer' => 'Los estados de las citas significan lo siguiente:
• Confirmada: Su cita está creada y es definitiva; solo tiene que acudir a la clínica a la hora indicada.
• Completada: La consulta se realizó; puede haberse añadido una receta, una factura o un resultado de laboratorio.
• Cancelada: La cita se canceló y ya no es válida.
• No Asistió: El paciente no acudió; en ese caso no se pueden reservar nuevas citas durante 7 días.
• Pendiente: Solo aparece en registros antiguos; significa que la cita esperaba aprobación.',
        ],
        3 => [
            'keywords' => [
                0 => 'prescription',
                1 => 'medication',
                2 => 'my medicine',
                3 => 'receta',
                4 => 'mi receta',
                5 => 'mis medicamentos',
                6 => 'mis medicinas',
            ],
            'answer' => 'Puede ver las recetas de dos maneras:
1. Haga clic en la tarjeta de la cita correspondiente en su panel.
2. O vaya a «Historial Médico» en el menú lateral para ver la lista completa de sus recetas.
Cada receta muestra el nombre del medicamento, la dosis y las instrucciones de uso.',
        ],
        4 => [
            'keywords' => [
                0 => 'lab result',
                1 => 'test result',
                2 => 'laboratory',
                3 => 'resultado de laboratorio',
                4 => 'resultados de análisis',
                5 => 'análisis de sangre',
                6 => 'mis análisis',
            ],
            'answer' => 'Para ver sus resultados de laboratorio:
1. Vaya a «Historial Médico» en el menú lateral.
2. Consulte la sección «Mis Resultados de Laboratorio», ordenada por fecha.
Los resultados aparecen automáticamente cuando su médico los añade; algunos incluyen además un informe en PDF descargable.',
        ],
        5 => [
            'keywords' => [
                0 => 'forgot password',
                1 => 'reset password',
                2 => 'olvidé mi contraseña',
                3 => 'olvide mi contraseña',
                4 => 'restablecer contraseña',
                5 => 'recuperar contraseña',
            ],
            'answer' => 'Para restablecer su contraseña:
1. Haga clic en «¿Olvidó su contraseña?» en la página de inicio de sesión.
2. Introduzca su correo electrónico registrado.
3. Haga clic en el enlace que recibirá por correo y establezca una nueva contraseña.
Si no ve el correo, revise la carpeta de spam.',
        ],
        6 => [
            'keywords' => [
                0 => 'profile',
                1 => 'update my info',
                2 => 'edit profile',
                3 => 'mi perfil',
                4 => 'editar perfil',
                5 => 'actualizar mis datos',
            ],
            'answer' => 'Para actualizar su perfil general (nombre, teléfono, dirección):
1. Haga clic en su icono de perfil, arriba a la derecha.
2. Seleccione «Perfil» en el menú.
3. Actualice los datos y guarde.
Para los datos de salud, use en cambio la pestaña «Perfil de Salud».',
        ],
        7 => [
            'keywords' => [
                0 => 'health profile',
                1 => 'blood type',
                2 => 'allergy',
                3 => 'chronic condition',
                4 => 'perfil de salud',
                5 => 'grupo sanguíneo',
                6 => 'alergias',
                7 => 'enfermedad crónica',
            ],
            'answer' => 'En su perfil de salud puede indicar grupo sanguíneo, estatura y peso, enfermedades crónicas y alergias, medicación actual, cirugías previas, antecedentes familiares y un contacto de emergencia. Vaya a «Perfil de Salud» en el menú lateral, rellene el formulario y guarde. Esto ayuda a sus médicos a valorarle con mayor precisión.',
        ],
        8 => [
            'keywords' => [
                0 => 'invoice',
                1 => 'payment',
                2 => 'bill',
                3 => 'factura',
                4 => 'pago',
                5 => 'pagar',
                6 => 'cuánto debo',
            ],
            'answer' => 'Cuando su cita se completa, su factura se genera automáticamente según la tarifa de consulta del médico. Puede consultar sus facturas y el estado de los pagos aquí:
• En la pestaña "Mis visitas anteriores", cada visita muestra la etiqueta "Pagada" o el botón "Pagar".
• En la pestaña "Historial Médico", la sección "Mis Facturas" lista todas sus facturas.
Al hacer clic en "Pagar" se abre la pantalla de pago. Allí verá el importe total, la parte que cubre la SGK si está asegurado y el importe que usted paga, y podrá pagar en línea con su tarjeta. Se le avisará por correo electrónico cuando se reciba el pago.',
        ],
        9 => [
            'keywords' => [
                0 => 'which doctor',
                1 => 'which specialty',
                2 => 'my complaint',
                3 => 'what should i do',
                4 => 'quick assessment',
                5 => 'evaluación rápida',
                6 => 'qué médico',
                7 => 'qué especialidad',
                8 => 'mis síntomas',
            ],
            'answer' => 'Si no está seguro de qué especialidad debe visitar, puede usar "Evaluación Rápida":
1. Vaya a la pestaña "Evaluación Rápida" del menú de la izquierda.
2. Elija la categoría de su molestia: Dolor / Presión en el Pecho, Dolor Abdominal, Dolor de Cabeza / Síntomas Neurológicos, Dolor Lumbar / de Espalda, Molestias Generales / Poco Claras, Salud Infantil (0-18 años), Problemas oculares, Problemas de la piel, Problemas de oído, nariz y garganta.
3. Responda a las preguntas de sí/no de esa categoría.
4. Indique desde cuándo tiene la molestia y su intensidad.
5. Consulte la especialidad recomendada, el nivel de urgencia, los consejos de "Qué debe hacer ahora" y los médicos de esa especialidad.
Si responde sí a ciertos signos graves (por ejemplo, dolor en el pecho que se extiende al brazo o pérdida repentina de visión), el resultado se muestra como urgente sea cual sea el resto de sus respuestas. El resultado se guarda y pueden verlo los médicos con los que tenga una cita en común. No es un diagnóstico médico, solo una orientación.',
        ],
        10 => [
            'keywords' => [
                0 => 'change language',
                1 => 'switch language',
                2 => 'language settings',
                3 => 'cambiar idioma',
                4 => 'cambiar el idioma',
                5 => 'idioma de la página',
            ],
            'answer' => 'Para cambiar el idioma de la aplicación, haga clic en el selector de idioma de la esquina superior derecha y elija entre turco, inglés, alemán, francés, ruso, árabe, español, italiano, chino o japonés. Su elección se guarda automáticamente y se aplica a toda la aplicación.',
        ],
        11 => [
            'keywords' => [
                0 => 'our doctors',
                1 => 'doctor list',
                2 => 'find a doctor',
                3 => 'search doctor',
                4 => 'lista de médicos',
                5 => 'buscar médico',
                6 => 'nuestros médicos',
                7 => 'encontrar un médico',
            ],
            'answer' => 'Para ver la lista completa de médicos, vaya a «Nuestros Médicos» en el menú lateral. Podrá ver la especialidad de cada médico y pasar directamente a reservar cita desde allí.',
        ],
        12 => [
            'keywords' => [
                0 => 'medical records',
                1 => 'my records',
                2 => 'health history',
                3 => 'historial médico',
                4 => 'mis registros',
                5 => 'historial de salud',
            ],
            'answer' => 'La pestaña «Historial Médico» tiene tres secciones: recetas, «Mis Resultados de Laboratorio» y «Mis Facturas», todo su historial de salud en un solo lugar. Aparece una insignia de notificación junto a la pestaña cuando se añaden registros nuevos.',
        ],
        13 => [
            'keywords' => [
                0 => 'notification',
                1 => 'badge',
                2 => 'what does the number mean',
                3 => 'notificaciones',
                4 => 'notificación',
                5 => 'insignia naranja',
                6 => 'qué significa el número',
            ],
            'answer' => 'La insignia naranja con un número junto a «Historial Médico» en el menú lateral indica cuántas recetas, resultados de laboratorio o facturas nuevas aún no ha revisado. Se actualiza al abrir la pestaña.',
        ],
        14 => [
            'keywords' => [
                0 => 'calendar',
                1 => 'add availability',
                2 => 'working hours',
                3 => 'doctor schedule',
                4 => 'calendario semanal',
                5 => 'agenda del médico',
                6 => 'mis citas de la semana',
                7 => 'horario de trabajo',
            ],
            'answer' => 'Los médicos no fijan por sí mismos su horario de trabajo; la clínica lo establece de forma fija, así que no necesita añadir disponibilidad. Para ver sus citas:
1. Abra "Calendario Semanal" en el menú de la izquierda.
2. Use los botones "Semana anterior" y "Semana siguiente" de la parte superior para cambiar de semana.
3. Haga clic en una cita para abrir el historial del paciente.
Puede ver las citas de hoy en la sección "Agenda de hoy" de la parte superior de la página.',
        ],
        15 => [
            'keywords' => [
                0 => 'patient history',
                1 => 'patient details',
                2 => 'summarize with ai',
                3 => 'ai summary',
                4 => 'historial del paciente',
                5 => 'resumen con ia',
                6 => 'resumir con ia',
            ],
            'answer' => 'Como médico, para ver el historial detallado de un paciente, haga clic en su nombre en su lista de citas. La página muestra el historial de citas y los resultados de laboratorio. Haga clic en el botón «Resumir con IA» de la tarjeta situada en la parte superior de la página para obtener un resumen automático del número de citas, los medicamentos recetados y los resultados de laboratorio recientes.',
        ],
        16 => [
            'keywords' => [
                0 => 'write prescription',
                1 => 'create prescription',
                2 => 'escribir receta',
                3 => 'crear receta',
                4 => 'emitir receta',
            ],
            'answer' => 'Para escribir una receta a un paciente, abra la página de detalle de la cita correspondiente y use «Escribir receta». Introduzca el nombre del medicamento, la dosis y las instrucciones de uso, y guarde.',
        ],
        17 => [
            'keywords' => [
                0 => 'add lab result',
                1 => 'enter test result',
                2 => 'añadir resultado de laboratorio',
                3 => 'ingresar resultado',
                4 => 'agregar resultado de análisis',
            ],
            'answer' => 'Para añadir el resultado de laboratorio de un paciente, vaya a la página de detalle de la cita correspondiente y seleccione «Resultado de laboratorio». Introduzca el nombre de la prueba, el resultado y la fecha. El sistema genera automáticamente un informe en PDF y lo hace visible para el paciente.',
        ],
        18 => [
            'keywords' => [
                0 => 'add patient',
                1 => 'new patient',
                2 => 'añadir paciente',
                3 => 'nuevo paciente',
                4 => 'registrar paciente',
            ],
            'answer' => 'En el panel de administración, para crear un nuevo registro de paciente, vaya a «Pacientes» en el menú lateral y haga clic en «+ Añadir paciente». Introduzca su nombre, correo electrónico, documento de identidad, fecha de nacimiento, teléfono y una contraseña temporal para completarlo.',
        ],
        19 => [
            'keywords' => [
                0 => 'add doctor',
                1 => 'new doctor',
                2 => 'añadir médico',
                3 => 'nuevo médico',
                4 => 'agregar doctor',
            ],
            'answer' => 'En el panel de administración, para crear un nuevo registro de médico, vaya a «Médicos» en el menú lateral y haga clic en «+ Añadir médico». Introduzca su nombre, correo electrónico, especialidad y una contraseña temporal para completarlo.',
        ],
        20 => [
            'keywords' => [
                0 => 'mark invoice paid',
                1 => 'mark as paid',
                2 => 'admin invoice',
                3 => 'marcar factura como pagada',
                4 => 'marcar como pagado',
                5 => 'factura pagada',
            ],
            'answer' => 'En el panel de administración, vaya a «Citas», busque la columna de factura de la cita correspondiente y haga clic en «Marcar como pagada». Esto actualiza el estado de la factura y se refleja para el paciente.',
        ],
        21 => [
            'keywords' => [
                0 => 'logout',
                1 => 'sign out',
                2 => 'log out',
                3 => 'cerrar sesión',
                4 => 'cerrar sesion',
                5 => 'salir de la cuenta',
                6 => 'desconectar',
            ],
            'answer' => 'Para cerrar sesión, haga clic en su menú de perfil, arriba a la derecha, y elija «Cerrar Sesión» en la lista.',
        ],
        22 => [
            'keywords' => [
                0 => 'what is healthdesk',
                1 => 'about this site',
                2 => 'what is this for',
                3 => 'qué es healthdesk',
                4 => 'para qué sirve',
                5 => 'acerca de este sitio',
            ],
            'answer' => 'HealthDesk es una plataforma de gestión hospitalaria en la que los pacientes pueden reservar citas y consultar recetas y resultados de laboratorio, los médicos pueden gestionar la atención de sus pacientes y los administradores pueden gestionar los registros de pacientes y médicos y las citas.',
        ],
        23 => [
            'keywords' => [
                0 => 'hola',
                1 => 'buenos días',
                2 => 'buenas tardes',
                3 => 'buenas noches',
            ],
            'answer' => '¡Hola! ¿Cómo puedo ayudarte? Puedes preguntar sobre citas, recetas, resultados de laboratorio, tu perfil de salud y más.',
        ],
        24 => [
            'keywords' => [
                0 => 'cómo estás',
                1 => 'qué tal',
                2 => 'cómo te va',
            ],
            'answer' => '¡Estoy bien, gracias! Listo para responder tus preguntas. ¿Cómo puedo ayudarte?',
        ],
        25 => [
            'keywords' => [
                0 => 'gracias',
                1 => 'muchas gracias',
            ],
            'answer' => '¡De nada! Avísame si tienes alguna otra pregunta.',
        ],
        26 => [
            'keywords' => [
                0 => 'adiós',
                1 => 'hasta luego',
                2 => 'que tengas un buen día',
            ],
            'answer' => '¡Hasta pronto! Que tengas un buen día.',
        ],
        27 => [
            'keywords' => [
                0 => 'quién eres',
                1 => 'eres un robot',
                2 => 'eres una ia',
                3 => 'eres una persona real',
            ],
            'answer' => 'Soy el asistente digital de HealthDesk — no una persona real, pero hago lo posible por responder tus preguntas sobre citas, historial médico y el sistema.',
        ],
        28 => [
            'keywords' => [
                0 => 'eliminar mi cuenta',
                1 => 'cerrar mi cuenta',
                2 => 'cancelar mi membresía',
            ],
            'answer' => 'Los pacientes pueden eliminar su propia cuenta desde la sección de eliminación de cuenta de la página Perfil. Si tiene una cita próxima, puede que tenga que cancelarla primero. Las cuentas de médicos y personal las cierra un administrador.',
        ],
        29 => [
            'keywords' => [
                0 => 'cambiar mi correo',
                1 => 'actualizar mi email',
            ],
            'answer' => 'Puedes actualizar tu correo electrónico desde el menú de perfil en la esquina superior derecha — ve a "Perfil", edita tus datos y guarda.',
        ],
        30 => [
            'keywords' => [
                0 => 'mis datos están seguros',
                1 => 'seguridad de datos',
                2 => 'política de privacidad',
            ],
            'answer' => 'Tus datos están protegidos y solo accesibles para el personal autorizado que te atiende. Para más detalles, consulta la página de Política de Privacidad al final de la página de inicio.',
        ],
        31 => [
            'keywords' => [
                0 => 'emergencia',
                1 => 'ambulancia',
                2 => 'ataque cardíaco',
                3 => 'no puedo respirar',
                4 => 'inconsciente',
                5 => 'envenenamiento',
                6 => 'sangrado severo',
            ],
            'answer' => 'Esto parece una emergencia. Por favor llame de inmediato al número de emergencias (112) o acuda a la sala de urgencias más cercana. Este asistente no puede ayudar en emergencias, solo con preguntas sobre la aplicación.',
        ],
        32 => [
            'keywords' => [
                0 => 'tengo miedo',
                1 => 'estoy preocupado',
                2 => 'estoy ansioso',
                3 => 'estoy nervioso',
                4 => 'estoy estresado',
            ],
            'answer' => 'Es totalmente normal sentirse así — las preocupaciones de salud afectan a todos. Hablar abiertamente con su médico puede ayudar a aliviar sus dudas. Le recomiendo anotar sus preguntas antes de la cita.',
        ],
        33 => [
            'keywords' => [
                0 => 'no me ayudaste',
                1 => 'esto es terrible',
                2 => 'no sirves',
                3 => 'no me entiendes',
            ],
            'answer' => 'Lamento no haber podido darte la respuesta que buscabas. ¿Podrías reformular tu pregunta? Si aún así no puedo ayudar, te recomiendo contactar directamente al equipo de soporte de HealthDesk.',
        ],
        34 => [
            'keywords' => [
                0 => 'eres genial',
                1 => 'me ayudaste mucho',
                2 => 'eres increíble',
                3 => 'eres asombroso',
            ],
            'answer' => '¡Muchas gracias, eso me alegra el día! Avísame si hay algo más en lo que pueda ayudar.',
        ],
        35 => [
            'keywords' => [
                0 => 'es de pago',
                1 => 'cuánto cuesta',
                2 => 'tengo que pagar',
                3 => 'es gratis usarlo',
            ],
            'answer' => 'Usar la plataforma HealthDesk (reservar citas, ver tus registros) es gratis. Las tarifas de consulta y tratamiento las fija tu médico y aparecen como factura después de la cita.',
        ],
        36 => [
            'keywords' => [
                0 => 'quiero hablar con un humano',
                1 => 'hablar con una persona real',
                2 => 'servicio al cliente',
                3 => 'equipo de soporte',
            ],
            'answer' => 'No puedo conectarte con un agente en vivo a través de este chat ahora mismo, pero si escribes tu pregunta aquí, haré lo posible por ayudarte.',
        ],
        37 => [
            'keywords' => [
                0 => 'dos citas el mismo día',
                1 => 'puedo reservar más de una cita',
                2 => 'varias citas el mismo día',
            ],
            'answer' => 'Sí, puedes reservar citas con diferentes médicos el mismo día. Sin embargo, no puedes reservar una segunda cita con el mismo médico en el mismo horario.',
        ],
        38 => [
            'keywords' => [
                0 => 'olvidé mi identificación',
                1 => 'no traje documentos',
                2 => 'necesito identificación para la cita',
            ],
            'answer' => 'Se recomienda llevar tu identificación a la cita, pero como tu número de identificación ya está registrado, normalmente puedes ser atendido sin ella — la decisión final depende de la clínica.',
        ],
        39 => [
            'keywords' => [
                0 => 'reprogramar mi cita',
                1 => 'cambiar la fecha',
                2 => 'aplazar la cita',
            ],
            'answer' => 'No hay una función directa de \'reprogramación\' por ahora, pero puedes cancelar tu cita actual y reservar una nueva fecha/hora. Cancelar y reservar de nuevo toma solo segundos.',
        ],
        40 => [
            'keywords' => [
                0 => 'descargar mi receta',
                1 => 'descargar pdf',
                2 => 'descargar el documento',
                3 => 'descargar mi factura',
            ],
            'answer' => 'Puedes descargar tus recetas, facturas y resultados de laboratorio en PDF. Ve a "Historial Médico", busca el registro y haz clic en el icono de descarga.',
        ],
        41 => [
            'keywords' => [
                0 => 'reservar para mi familia',
                1 => 'cita para mi hijo',
                2 => 'reservar para mis padres',
            ],
            'answer' => 'Como cada cuenta pertenece a una sola persona, no puedes reservar citas para familiares desde la misma cuenta. Necesitarán su propia cuenta.',
        ],
        42 => [
            'keywords' => [
                0 => 'el médico no vino',
                1 => 'el médico canceló',
                2 => 'qué pasa si el médico cancela',
            ],
            'answer' => 'Si tu médico cancela la cita, esta pasa automáticamente a estado "Cancelada" y recibirás una notificación. Luego puedes explorar la lista de médicos para reservar una nueva.',
        ],
        43 => [
            'keywords' => [
                0 => 'cuéntame un chiste',
                1 => 'di algo gracioso',
            ],
            'answer' => '¿Por qué los médicos nunca juegan a las cartas? ¡Porque siempre están revisando a sus pacientes! 😄 Ahora en serio, ¿en qué puedo ayudarte?',
        ],
        44 => [
            'keywords' => [
                0 => 'cómo está el clima',
                1 => 'va a llover',
            ],
            'answer' => 'Lamentablemente no sé sobre el clima, ¡solo me encargo de tus citas médicas! Pero por si acaso, lleva un paraguas.',
        ],
        45 => [
            'keywords' => [
                0 => 'recordatorio de cita',
                1 => 'recuérdame',
                2 => 'para no olvidar',
            ],
            'answer' => 'Recibirás automáticamente una notificación a tu correo registrado cuando se cree una cita o cambie su estado. También puedes ver todas tus citas en cualquier momento desde tu panel.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'seguro',
                2 => 'seguridad social',
                3 => 'cuánto cubre la sgk',
                4 => 'cobertura',
            ],
            'answer' => 'Si está cubierto por la SGK, la parte que paga la SGK se calcula automáticamente cuando su médico emite una factura. En la pantalla de pago verá por separado el importe total, la cobertura de la SGK y el importe que usted paga.
Su estado de SGK aparece en la página "Perfil de Salud" con la insignia "Cubierto por la SGK" o "No cubierto por la SGK". Solo un administrador puede actualizarlo; contacte con la clínica si debe cambiarse.
Si no está cubierto por la SGK, se le factura el importe completo.',
        ],
    ],
];
