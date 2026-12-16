import RevenueCycleWorkspace from '../../../components/RevenueCycleWorkspace';
export default async function PaymentsPage({params}:{params:Promise<{slug?:string[]}>}){return <RevenueCycleWorkspace kind="cashier" slug={(await params).slug}/>}
