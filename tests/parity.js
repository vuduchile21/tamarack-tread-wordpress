// Every size below must give the same numbers and the same drawing in PHP and in the browser script.
const P=require(process.argv[2]),j=JSON.parse(require('fs').readFileSync(process.argv[3]));let bad=0;
for(const c of j.all){const e=P.estimate(c.deck,j.rates),s=P.plan(c.deck,'c');
const vb=c.svg.match(/viewBox="([^"]+)"/)[1],inner=c.svg.slice(c.svg.indexOf('>')+1,-6);
const ok=JSON.stringify(e)===JSON.stringify(c.e)&&vb===s.viewBox&&inner===s.inner;
if(!ok&&bad++<2){let i=0;while(inner[i]===s.inner[i]&&i<inner.length)i++;console.log(c.deck,c.e,e,vb,s.viewBox,inner.slice(i-60,i+40),'|',s.inner.slice(i-60,i+40))}}
console.log(`${j.all.length-bad} of ${j.all.length} decks match`);process.exit(bad?1:0)
