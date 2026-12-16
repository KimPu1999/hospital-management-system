import HrWorkspace from '../../../components/HrWorkspace';
export default async function EmployeePage({params}:{params:Promise<{slug?:string[]}>}){return <HrWorkspace kind="employee" slug={(await params).slug}/>}
