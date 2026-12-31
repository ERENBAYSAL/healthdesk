import Alpine from 'alpinejs';
import assistant from './assistant';
import healthTools from './health-tools';
import startLive from './live';
import patientBooking from './patient-booking';
import staffBooking from './staff-booking';
import timeOffCalendar from './time-off-calendar';
import { followUp, medicineRows, templateSaver } from './visit';

window.Alpine = Alpine;

Alpine.data('assistant', assistant);
Alpine.data('healthTools', healthTools);
Alpine.data('followUp', followUp);
Alpine.data('patientBooking', patientBooking);
Alpine.data('staffBooking', staffBooking);
Alpine.data('timeOffCalendar', timeOffCalendar);
Alpine.data('medicineRows', medicineRows);
Alpine.data('templateSaver', templateSaver);
Alpine.start();
startLive();
