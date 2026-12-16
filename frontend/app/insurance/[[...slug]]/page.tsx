import RevenueCycleWorkspace from '../../../components/RevenueCycleWorkspace';
export default async function InsurancePage({params}:{params:Promise<{slug?:string[]}>}){return <RevenueCycleWorkspace kind="insurance" slug={(await params).slug}/>}
