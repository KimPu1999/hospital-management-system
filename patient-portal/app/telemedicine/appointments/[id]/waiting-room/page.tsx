import { PatientTelemedicineAppointmentPage } from '../../../../../components/PatientTelemedicinePage';
export const dynamic = 'force-dynamic';
export default async function TelemedicineWaitingRoom({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <PatientTelemedicineAppointmentPage appointmentId={id} subpage="waiting-room" />; }
