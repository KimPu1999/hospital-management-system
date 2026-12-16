import RevenueCycleWorkspace from '../../../components/RevenueCycleWorkspace';
export default async function RevenueCyclePage({params}:{params:Promise<{slug?:string[]}>}){return <RevenueCycleWorkspace kind="revenue-cycle" slug={(await params).slug}/>}
