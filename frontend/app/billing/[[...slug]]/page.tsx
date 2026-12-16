import RevenueCycleWorkspace from '../../../components/RevenueCycleWorkspace';
export default async function BillingPage({params}:{params:Promise<{slug?:string[]}>}){return <RevenueCycleWorkspace kind="billing" slug={(await params).slug}/>}
