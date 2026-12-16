'use client';

import {useEffect} from 'react';

export default function Error({error,reset}:{error:Error & {digest?:string};reset:()=>void}){
  useEffect(()=>{console.error('MEDICORE route error',error)},[error]);
  return <main className="runtime-error"><div className="runtime-error-card"><span className="runtime-error-mark">!</span><p className="eyebrow">MEDICORE HEALTH SYSTEM</p><h1>This workspace could not be loaded</h1><p>The page encountered a temporary application error. Your clinical records were not changed.</p><div className="runtime-error-actions"><button className="btn btn-primary" onClick={()=>reset()}>Try again</button><a className="btn btn-secondary" href="/dashboard">Go to dashboard</a></div>{error.digest&&<small>Reference: {error.digest}</small>}</div></main>
}
