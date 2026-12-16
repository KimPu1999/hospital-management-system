import FinanceWorkspace from '../../../components/FinanceWorkspace';
export default async function FinancePage({params}:{params:Promise<{slug?:string[]}>}){return <FinanceWorkspace slug={(await params).slug}/>}
