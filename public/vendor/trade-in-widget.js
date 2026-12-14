var TradeInCalculator=function($){"use strict";var ot=Object.defineProperty;var at=($,y,_)=>y in $?ot($,y,{enumerable:!0,configurable:!0,writable:!0,value:_}):$[y]=_;var G=($,y,_)=>at($,typeof y!="symbol"?y+"":y,_);/**
 * @license
 * Copyright 2019 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */var Ee;const y=globalThis,_=y.ShadowRoot&&(y.ShadyCSS===void 0||y.ShadyCSS.nativeShadow)&&"adoptedStyleSheets"in Document.prototype&&"replace"in CSSStyleSheet.prototype,j=Symbol(),te=new WeakMap;let ie=class{constructor(e,t,r){if(this._$cssResult$=!0,r!==j)throw Error("CSSResult is not constructable. Use `unsafeCSS` or `css` instead.");this.cssText=e,this.t=t}get styleSheet(){let e=this.o;const t=this.t;if(_&&e===void 0){const r=t!==void 0&&t.length===1;r&&(e=te.get(t)),e===void 0&&((this.o=e=new CSSStyleSheet).replaceSync(this.cssText),r&&te.set(t,e))}return e}toString(){return this.cssText}};const Se=s=>new ie(typeof s=="string"?s:s+"",void 0,j),Ae=(s,...e)=>{const t=s.length===1?s[0]:e.reduce((r,i,n)=>r+(o=>{if(o._$cssResult$===!0)return o.cssText;if(typeof o=="number")return o;throw Error("Value passed to 'css' function must be a 'css' function result: "+o+". Use 'unsafeCSS' to pass non-literal values, but take care to ensure page security.")})(i)+s[n+1],s[0]);return new ie(t,s,j)},xe=(s,e)=>{if(_)s.adoptedStyleSheets=e.map(t=>t instanceof CSSStyleSheet?t:t.styleSheet);else for(const t of e){const r=document.createElement("style"),i=y.litNonce;i!==void 0&&r.setAttribute("nonce",i),r.textContent=t.cssText,s.appendChild(r)}},re=_?s=>s:s=>s instanceof CSSStyleSheet?(e=>{let t="";for(const r of e.cssRules)t+=r.cssText;return Se(t)})(s):s;/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const{is:we,defineProperty:Ce,getOwnPropertyDescriptor:ke,getOwnPropertyNames:Te,getOwnPropertySymbols:Pe,getPrototypeOf:Ie}=Object,E=globalThis,se=E.trustedTypes,Ne=se?se.emptyScript:"",W=E.reactiveElementPolyfillSupport,N=(s,e)=>s,Q={toAttribute(s,e){switch(e){case Boolean:s=s?Ne:null;break;case Object:case Array:s=s==null?s:JSON.stringify(s)}return s},fromAttribute(s,e){let t=s;switch(e){case Boolean:t=s!==null;break;case Number:t=s===null?null:Number(s);break;case Object:case Array:try{t=JSON.parse(s)}catch{t=null}}return t}},ne=(s,e)=>!we(s,e),oe={attribute:!0,type:String,converter:Q,reflect:!1,useDefault:!1,hasChanged:ne};Symbol.metadata??(Symbol.metadata=Symbol("metadata")),E.litPropertyMetadata??(E.litPropertyMetadata=new WeakMap);let T=class extends HTMLElement{static addInitializer(e){this._$Ei(),(this.l??(this.l=[])).push(e)}static get observedAttributes(){return this.finalize(),this._$Eh&&[...this._$Eh.keys()]}static createProperty(e,t=oe){if(t.state&&(t.attribute=!1),this._$Ei(),this.prototype.hasOwnProperty(e)&&((t=Object.create(t)).wrapped=!0),this.elementProperties.set(e,t),!t.noAccessor){const r=Symbol(),i=this.getPropertyDescriptor(e,r,t);i!==void 0&&Ce(this.prototype,e,i)}}static getPropertyDescriptor(e,t,r){const{get:i,set:n}=ke(this.prototype,e)??{get(){return this[t]},set(o){this[t]=o}};return{get:i,set(o){const a=i==null?void 0:i.call(this);n==null||n.call(this,o),this.requestUpdate(e,a,r)},configurable:!0,enumerable:!0}}static getPropertyOptions(e){return this.elementProperties.get(e)??oe}static _$Ei(){if(this.hasOwnProperty(N("elementProperties")))return;const e=Ie(this);e.finalize(),e.l!==void 0&&(this.l=[...e.l]),this.elementProperties=new Map(e.elementProperties)}static finalize(){if(this.hasOwnProperty(N("finalized")))return;if(this.finalized=!0,this._$Ei(),this.hasOwnProperty(N("properties"))){const t=this.properties,r=[...Te(t),...Pe(t)];for(const i of r)this.createProperty(i,t[i])}const e=this[Symbol.metadata];if(e!==null){const t=litPropertyMetadata.get(e);if(t!==void 0)for(const[r,i]of t)this.elementProperties.set(r,i)}this._$Eh=new Map;for(const[t,r]of this.elementProperties){const i=this._$Eu(t,r);i!==void 0&&this._$Eh.set(i,t)}this.elementStyles=this.finalizeStyles(this.styles)}static finalizeStyles(e){const t=[];if(Array.isArray(e)){const r=new Set(e.flat(1/0).reverse());for(const i of r)t.unshift(re(i))}else e!==void 0&&t.push(re(e));return t}static _$Eu(e,t){const r=t.attribute;return r===!1?void 0:typeof r=="string"?r:typeof e=="string"?e.toLowerCase():void 0}constructor(){super(),this._$Ep=void 0,this.isUpdatePending=!1,this.hasUpdated=!1,this._$Em=null,this._$Ev()}_$Ev(){var e;this._$ES=new Promise(t=>this.enableUpdating=t),this._$AL=new Map,this._$E_(),this.requestUpdate(),(e=this.constructor.l)==null||e.forEach(t=>t(this))}addController(e){var t;(this._$EO??(this._$EO=new Set)).add(e),this.renderRoot!==void 0&&this.isConnected&&((t=e.hostConnected)==null||t.call(e))}removeController(e){var t;(t=this._$EO)==null||t.delete(e)}_$E_(){const e=new Map,t=this.constructor.elementProperties;for(const r of t.keys())this.hasOwnProperty(r)&&(e.set(r,this[r]),delete this[r]);e.size>0&&(this._$Ep=e)}createRenderRoot(){const e=this.shadowRoot??this.attachShadow(this.constructor.shadowRootOptions);return xe(e,this.constructor.elementStyles),e}connectedCallback(){var e;this.renderRoot??(this.renderRoot=this.createRenderRoot()),this.enableUpdating(!0),(e=this._$EO)==null||e.forEach(t=>{var r;return(r=t.hostConnected)==null?void 0:r.call(t)})}enableUpdating(e){}disconnectedCallback(){var e;(e=this._$EO)==null||e.forEach(t=>{var r;return(r=t.hostDisconnected)==null?void 0:r.call(t)})}attributeChangedCallback(e,t,r){this._$AK(e,r)}_$ET(e,t){var n;const r=this.constructor.elementProperties.get(e),i=this.constructor._$Eu(e,r);if(i!==void 0&&r.reflect===!0){const o=(((n=r.converter)==null?void 0:n.toAttribute)!==void 0?r.converter:Q).toAttribute(t,r.type);this._$Em=e,o==null?this.removeAttribute(i):this.setAttribute(i,o),this._$Em=null}}_$AK(e,t){var n,o;const r=this.constructor,i=r._$Eh.get(e);if(i!==void 0&&this._$Em!==i){const a=r.getPropertyOptions(i),l=typeof a.converter=="function"?{fromAttribute:a.converter}:((n=a.converter)==null?void 0:n.fromAttribute)!==void 0?a.converter:Q;this._$Em=i;const c=l.fromAttribute(t,a.type);this[i]=c??((o=this._$Ej)==null?void 0:o.get(i))??c,this._$Em=null}}requestUpdate(e,t,r,i=!1,n){var o;if(e!==void 0){const a=this.constructor;if(i===!1&&(n=this[e]),r??(r=a.getPropertyOptions(e)),!((r.hasChanged??ne)(n,t)||r.useDefault&&r.reflect&&n===((o=this._$Ej)==null?void 0:o.get(e))&&!this.hasAttribute(a._$Eu(e,r))))return;this.C(e,t,r)}this.isUpdatePending===!1&&(this._$ES=this._$EP())}C(e,t,{useDefault:r,reflect:i,wrapped:n},o){r&&!(this._$Ej??(this._$Ej=new Map)).has(e)&&(this._$Ej.set(e,o??t??this[e]),n!==!0||o!==void 0)||(this._$AL.has(e)||(this.hasUpdated||r||(t=void 0),this._$AL.set(e,t)),i===!0&&this._$Em!==e&&(this._$Eq??(this._$Eq=new Set)).add(e))}async _$EP(){this.isUpdatePending=!0;try{await this._$ES}catch(t){Promise.reject(t)}const e=this.scheduleUpdate();return e!=null&&await e,!this.isUpdatePending}scheduleUpdate(){return this.performUpdate()}performUpdate(){var r;if(!this.isUpdatePending)return;if(!this.hasUpdated){if(this.renderRoot??(this.renderRoot=this.createRenderRoot()),this._$Ep){for(const[n,o]of this._$Ep)this[n]=o;this._$Ep=void 0}const i=this.constructor.elementProperties;if(i.size>0)for(const[n,o]of i){const{wrapped:a}=o,l=this[n];a!==!0||this._$AL.has(n)||l===void 0||this.C(n,void 0,o,l)}}let e=!1;const t=this._$AL;try{e=this.shouldUpdate(t),e?(this.willUpdate(t),(r=this._$EO)==null||r.forEach(i=>{var n;return(n=i.hostUpdate)==null?void 0:n.call(i)}),this.update(t)):this._$EM()}catch(i){throw e=!1,this._$EM(),i}e&&this._$AE(t)}willUpdate(e){}_$AE(e){var t;(t=this._$EO)==null||t.forEach(r=>{var i;return(i=r.hostUpdated)==null?void 0:i.call(r)}),this.hasUpdated||(this.hasUpdated=!0,this.firstUpdated(e)),this.updated(e)}_$EM(){this._$AL=new Map,this.isUpdatePending=!1}get updateComplete(){return this.getUpdateComplete()}getUpdateComplete(){return this._$ES}shouldUpdate(e){return!0}update(e){this._$Eq&&(this._$Eq=this._$Eq.forEach(t=>this._$ET(t,this[t]))),this._$EM()}updated(e){}firstUpdated(e){}};T.elementStyles=[],T.shadowRootOptions={mode:"open"},T[N("elementProperties")]=new Map,T[N("finalized")]=new Map,W==null||W({ReactiveElement:T}),(E.reactiveElementVersions??(E.reactiveElementVersions=[])).push("2.1.2");/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const R=globalThis,ae=s=>s,H=R.trustedTypes,le=H?H.createPolicy("lit-html",{createHTML:s=>s}):void 0,ce="$lit$",S=`lit$${Math.random().toFixed(9).slice(2)}$`,de="?"+S,Re=`<${de}>`,x=document,O=()=>x.createComment(""),D=s=>s===null||typeof s!="object"&&typeof s!="function",Y=Array.isArray,Oe=s=>Y(s)||typeof(s==null?void 0:s[Symbol.iterator])=="function",K=`[ 	
\f\r]`,L=/<(?:(!--|\/[^a-zA-Z])|(\/?[a-zA-Z][^>\s]*)|(\/?$))/g,ue=/-->/g,pe=/>/g,w=RegExp(`>|${K}(?:([^\\s"'>=/]+)(${K}*=${K}*(?:[^ 	
\f\r"'\`<>=]|("|')|))|$)`,"g"),he=/'/g,me=/"/g,be=/^(?:script|style|textarea|title)$/i,De=s=>(e,...t)=>({_$litType$:s,strings:e,values:t}),u=De(1),P=Symbol.for("lit-noChange"),m=Symbol.for("lit-nothing"),fe=new WeakMap,C=x.createTreeWalker(x,129);function ge(s,e){if(!Y(s)||!s.hasOwnProperty("raw"))throw Error("invalid template strings array");return le!==void 0?le.createHTML(e):e}const Le=(s,e)=>{const t=s.length-1,r=[];let i,n=e===2?"<svg>":e===3?"<math>":"",o=L;for(let a=0;a<t;a++){const l=s[a];let c,h,d=-1,b=0;for(;b<l.length&&(o.lastIndex=b,h=o.exec(l),h!==null);)b=o.lastIndex,o===L?h[1]==="!--"?o=ue:h[1]!==void 0?o=pe:h[2]!==void 0?(be.test(h[2])&&(i=RegExp("</"+h[2],"g")),o=w):h[3]!==void 0&&(o=w):o===w?h[0]===">"?(o=i??L,d=-1):h[1]===void 0?d=-2:(d=o.lastIndex-h[2].length,c=h[1],o=h[3]===void 0?w:h[3]==='"'?me:he):o===me||o===he?o=w:o===ue||o===pe?o=L:(o=w,i=void 0);const g=o===w&&s[a+1].startsWith("/>")?" ":"";n+=o===L?l+Re:d>=0?(r.push(c),l.slice(0,d)+ce+l.slice(d)+S+g):l+S+(d===-2?a:g)}return[ge(s,n+(s[t]||"<?>")+(e===2?"</svg>":e===3?"</math>":"")),r]};class q{constructor({strings:e,_$litType$:t},r){let i;this.parts=[];let n=0,o=0;const a=e.length-1,l=this.parts,[c,h]=Le(e,t);if(this.el=q.createElement(c,r),C.currentNode=this.el.content,t===2||t===3){const d=this.el.content.firstChild;d.replaceWith(...d.childNodes)}for(;(i=C.nextNode())!==null&&l.length<a;){if(i.nodeType===1){if(i.hasAttributes())for(const d of i.getAttributeNames())if(d.endsWith(ce)){const b=h[o++],g=i.getAttribute(d).split(S),p=/([.?@])?(.*)/.exec(b);l.push({type:1,index:n,name:p[2],strings:g,ctor:p[1]==="."?Ue:p[1]==="?"?Be:p[1]==="@"?Me:V}),i.removeAttribute(d)}else d.startsWith(S)&&(l.push({type:6,index:n}),i.removeAttribute(d));if(be.test(i.tagName)){const d=i.textContent.split(S),b=d.length-1;if(b>0){i.textContent=H?H.emptyScript:"";for(let g=0;g<b;g++)i.append(d[g],O()),C.nextNode(),l.push({type:2,index:++n});i.append(d[b],O())}}}else if(i.nodeType===8)if(i.data===de)l.push({type:2,index:n});else{let d=-1;for(;(d=i.data.indexOf(S,d+1))!==-1;)l.push({type:7,index:n}),d+=S.length-1}n++}}static createElement(e,t){const r=x.createElement("template");return r.innerHTML=e,r}}function I(s,e,t=s,r){var o,a;if(e===P)return e;let i=r!==void 0?(o=t._$Co)==null?void 0:o[r]:t._$Cl;const n=D(e)?void 0:e._$litDirective$;return(i==null?void 0:i.constructor)!==n&&((a=i==null?void 0:i._$AO)==null||a.call(i,!1),n===void 0?i=void 0:(i=new n(s),i._$AT(s,t,r)),r!==void 0?(t._$Co??(t._$Co=[]))[r]=i:t._$Cl=i),i!==void 0&&(e=I(s,i._$AS(s,e.values),i,r)),e}class qe{constructor(e,t){this._$AV=[],this._$AN=void 0,this._$AD=e,this._$AM=t}get parentNode(){return this._$AM.parentNode}get _$AU(){return this._$AM._$AU}u(e){const{el:{content:t},parts:r}=this._$AD,i=((e==null?void 0:e.creationScope)??x).importNode(t,!0);C.currentNode=i;let n=C.nextNode(),o=0,a=0,l=r[0];for(;l!==void 0;){if(o===l.index){let c;l.type===2?c=new U(n,n.nextSibling,this,e):l.type===1?c=new l.ctor(n,l.name,l.strings,this,e):l.type===6&&(c=new He(n,this,e)),this._$AV.push(c),l=r[++a]}o!==(l==null?void 0:l.index)&&(n=C.nextNode(),o++)}return C.currentNode=x,i}p(e){let t=0;for(const r of this._$AV)r!==void 0&&(r.strings!==void 0?(r._$AI(e,r,t),t+=r.strings.length-2):r._$AI(e[t])),t++}}class U{get _$AU(){var e;return((e=this._$AM)==null?void 0:e._$AU)??this._$Cv}constructor(e,t,r,i){this.type=2,this._$AH=m,this._$AN=void 0,this._$AA=e,this._$AB=t,this._$AM=r,this.options=i,this._$Cv=(i==null?void 0:i.isConnected)??!0}get parentNode(){let e=this._$AA.parentNode;const t=this._$AM;return t!==void 0&&(e==null?void 0:e.nodeType)===11&&(e=t.parentNode),e}get startNode(){return this._$AA}get endNode(){return this._$AB}_$AI(e,t=this){e=I(this,e,t),D(e)?e===m||e==null||e===""?(this._$AH!==m&&this._$AR(),this._$AH=m):e!==this._$AH&&e!==P&&this._(e):e._$litType$!==void 0?this.$(e):e.nodeType!==void 0?this.T(e):Oe(e)?this.k(e):this._(e)}O(e){return this._$AA.parentNode.insertBefore(e,this._$AB)}T(e){this._$AH!==e&&(this._$AR(),this._$AH=this.O(e))}_(e){this._$AH!==m&&D(this._$AH)?this._$AA.nextSibling.data=e:this.T(x.createTextNode(e)),this._$AH=e}$(e){var n;const{values:t,_$litType$:r}=e,i=typeof r=="number"?this._$AC(e):(r.el===void 0&&(r.el=q.createElement(ge(r.h,r.h[0]),this.options)),r);if(((n=this._$AH)==null?void 0:n._$AD)===i)this._$AH.p(t);else{const o=new qe(i,this),a=o.u(this.options);o.p(t),this.T(a),this._$AH=o}}_$AC(e){let t=fe.get(e.strings);return t===void 0&&fe.set(e.strings,t=new q(e)),t}k(e){Y(this._$AH)||(this._$AH=[],this._$AR());const t=this._$AH;let r,i=0;for(const n of e)i===t.length?t.push(r=new U(this.O(O()),this.O(O()),this,this.options)):r=t[i],r._$AI(n),i++;i<t.length&&(this._$AR(r&&r._$AB.nextSibling,i),t.length=i)}_$AR(e=this._$AA.nextSibling,t){var r;for((r=this._$AP)==null?void 0:r.call(this,!1,!0,t);e!==this._$AB;){const i=ae(e).nextSibling;ae(e).remove(),e=i}}setConnected(e){var t;this._$AM===void 0&&(this._$Cv=e,(t=this._$AP)==null||t.call(this,e))}}class V{get tagName(){return this.element.tagName}get _$AU(){return this._$AM._$AU}constructor(e,t,r,i,n){this.type=1,this._$AH=m,this._$AN=void 0,this.element=e,this.name=t,this._$AM=i,this.options=n,r.length>2||r[0]!==""||r[1]!==""?(this._$AH=Array(r.length-1).fill(new String),this.strings=r):this._$AH=m}_$AI(e,t=this,r,i){const n=this.strings;let o=!1;if(n===void 0)e=I(this,e,t,0),o=!D(e)||e!==this._$AH&&e!==P,o&&(this._$AH=e);else{const a=e;let l,c;for(e=n[0],l=0;l<n.length-1;l++)c=I(this,a[r+l],t,l),c===P&&(c=this._$AH[l]),o||(o=!D(c)||c!==this._$AH[l]),c===m?e=m:e!==m&&(e+=(c??"")+n[l+1]),this._$AH[l]=c}o&&!i&&this.j(e)}j(e){e===m?this.element.removeAttribute(this.name):this.element.setAttribute(this.name,e??"")}}class Ue extends V{constructor(){super(...arguments),this.type=3}j(e){this.element[this.name]=e===m?void 0:e}}class Be extends V{constructor(){super(...arguments),this.type=4}j(e){this.element.toggleAttribute(this.name,!!e&&e!==m)}}class Me extends V{constructor(e,t,r,i,n){super(e,t,r,i,n),this.type=5}_$AI(e,t=this){if((e=I(this,e,t,0)??m)===P)return;const r=this._$AH,i=e===m&&r!==m||e.capture!==r.capture||e.once!==r.once||e.passive!==r.passive,n=e!==m&&(r===m||i);i&&this.element.removeEventListener(this.name,this,r),n&&this.element.addEventListener(this.name,this,e),this._$AH=e}handleEvent(e){var t;typeof this._$AH=="function"?this._$AH.call(((t=this.options)==null?void 0:t.host)??this.element,e):this._$AH.handleEvent(e)}}class He{constructor(e,t,r){this.element=e,this.type=6,this._$AN=void 0,this._$AM=t,this.options=r}get _$AU(){return this._$AM._$AU}_$AI(e){I(this,e)}}const X=R.litHtmlPolyfillSupport;X==null||X(q,U),(R.litHtmlVersions??(R.litHtmlVersions=[])).push("3.3.3");const Ve=(s,e,t)=>{const r=(t==null?void 0:t.renderBefore)??e;let i=r._$litPart$;if(i===void 0){const n=(t==null?void 0:t.renderBefore)??null;r._$litPart$=i=new U(e.insertBefore(O(),n),n,void 0,t??{})}return i._$AI(s),i};/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const k=globalThis;class B extends T{constructor(){super(...arguments),this.renderOptions={host:this},this._$Do=void 0}createRenderRoot(){var t;const e=super.createRenderRoot();return(t=this.renderOptions).renderBefore??(t.renderBefore=e.firstChild),e}update(e){const t=this.render();this.hasUpdated||(this.renderOptions.isConnected=this.isConnected),super.update(e),this._$Do=Ve(t,this.renderRoot,this.renderOptions)}connectedCallback(){var e;super.connectedCallback(),(e=this._$Do)==null||e.setConnected(!0)}disconnectedCallback(){var e;super.disconnectedCallback(),(e=this._$Do)==null||e.setConnected(!1)}render(){return P}}B._$litElement$=!0,B.finalized=!0,(Ee=k.litElementHydrateSupport)==null||Ee.call(k,{LitElement:B});const J=k.litElementPolyfillSupport;J==null||J({LitElement:B}),(k.litElementVersions??(k.litElementVersions=[])).push("4.2.2");const ze=Ae`
    :host {
        display: block;
        width: 100%;
        box-sizing: border-box;
        font-family: 'IBM Plex Sans Arabic', sans-serif;
        --ti-primary: #2563eb;
        --ti-bg: #ffffff;
        --ti-text: #111827;
        --ti-radius: 14px;
        --ti-muted: #6b7280;
        --ti-border: rgba(17, 24, 39, 0.1);
        --ti-surface: color-mix(in srgb, var(--ti-primary) 6%, var(--ti-bg));
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    .ti-card {
        font-family: inherit;
        background: var(--ti-bg);
        color: var(--ti-text);
        border-radius: var(--ti-radius);
        border: 1px solid var(--ti-border);
        padding: 1.5rem;
        max-width: 480px;
        margin: 0 auto;
        box-shadow: 0 8px 24px rgba(17, 24, 39, 0.08);
        animation: ti-fade-in 0.2s ease;
    }

    .ti-card[dir='rtl'] {
        text-align: right;
    }

    .ti-card[dir='rtl'] .ti-checkbox-group {
        margin-left: 0;
        margin-right: 1.6rem;
    }

    .ti-card button,
    .ti-card input,
    .ti-card select,
    .ti-card textarea {
        font-family: inherit;
    }

    @keyframes ti-fade-in {
        from {
            opacity: 0;
            transform: translateY(4px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .ti-eyebrow {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--ti-muted);
        margin-bottom: 0.75rem;
    }

    .ti-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0 0 0.25rem;
        letter-spacing: -0.01em;
    }

    .ti-subtitle {
        color: var(--ti-muted);
        font-size: 0.9rem;
        margin: 0 0 1.25rem;
    }

    .ti-progress-track {
        display: flex;
        gap: 4px;
        margin-bottom: 1.25rem;
    }

    .ti-progress-dot {
        flex: 1;
        height: 5px;
        border-radius: 999px;
        background: var(--ti-border);
        transition: background 0.2s ease;
    }

    .ti-progress-dot.is-active {
        background: var(--ti-primary);
    }

    .ti-field {
        margin-bottom: 1.1rem;
    }

    .ti-label {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.4rem;
    }

    .ti-select,
    .ti-input {
        width: 100%;
        padding: 0.7rem 0.85rem;
        border-radius: calc(var(--ti-radius) - 6px);
        border: 1.5px solid var(--ti-border);
        font-size: 0.95rem;
        background: var(--ti-bg);
        color: var(--ti-text);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ti-select {
        padding-right: 2.5rem;
    }

    .ti-card[dir='rtl'] .ti-select {
        padding-right: 0.85rem;
        padding-left: 2.5rem;
    }

    .ti-select:focus-visible,
    .ti-input:focus-visible {
        outline: none;
        border-color: var(--ti-primary);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--ti-primary) 20%, transparent);
    }

    .ti-option {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.75rem 0.9rem;
        border-radius: calc(var(--ti-radius) - 4px);
        border: 1.5px solid var(--ti-border);
        margin-bottom: 0.6rem;
        cursor: pointer;
        font-size: 0.92rem;
        transition: border-color 0.15s ease, background 0.15s ease, transform 0.1s ease;
    }

    .ti-option:hover {
        border-color: color-mix(in srgb, var(--ti-primary) 45%, var(--ti-border));
    }

    .ti-option:active {
        transform: scale(0.99);
    }

    .ti-option.is-active {
        border-color: var(--ti-primary);
        background: var(--ti-surface);
        font-weight: 600;
    }

    .ti-option input[type='radio'] {
        accent-color: var(--ti-primary);
        width: 1.05rem;
        height: 1.05rem;
        flex-shrink: 0;
    }

    .ti-checkbox-group {
        margin: 0.4rem 0 1.1rem 1.6rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .ti-checkbox-group label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .ti-checkbox-group input[type='checkbox'] {
        accent-color: var(--ti-primary);
        width: 1rem;
        height: 1rem;
    }

    .ti-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 1.5rem;
    }

    .ti-btn {
        padding: 0.7rem 1.2rem;
        border-radius: calc(var(--ti-radius) - 4px);
        border: none;
        font-size: 0.92rem;
        font-weight: 600;
        cursor: pointer;
        transition: filter 0.15s ease, transform 0.1s ease, background 0.15s ease;
    }

    .ti-btn:active {
        transform: scale(0.98);
    }

    .ti-btn.is-primary {
        background: var(--ti-primary);
        color: #fff;
        flex: 1;
    }

    .ti-btn.is-primary:hover:not(:disabled) {
        filter: brightness(0.92);
    }

    .ti-btn.is-secondary {
        background: transparent;
        color: var(--ti-muted);
        border: 1.5px solid var(--ti-border);
    }

    .ti-btn.is-secondary:hover:not(:disabled) {
        background: var(--ti-surface);
        color: var(--ti-text);
    }

    .ti-btn.is-ghost {
        background: transparent;
        color: var(--ti-muted);
        padding: 0.7rem 0.5rem;
    }

    .ti-btn.is-ghost:hover:not(:disabled) {
        color: var(--ti-text);
    }

    .ti-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .ti-error {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #b91c1c;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: calc(var(--ti-radius) - 6px);
        padding: 0.6rem 0.8rem;
        font-size: 0.85rem;
        margin-bottom: 0.9rem;
    }

    .ti-result {
        text-align: center;
    }

    .ti-result-value {
        font-size: 2.25rem;
        font-weight: 800;
        color: var(--ti-primary);
        margin: 0.4rem 0 0.25rem;
        letter-spacing: -0.02em;
    }

    .ti-result-breakdown {
        color: var(--ti-muted);
        font-size: 0.85rem;
        margin: 0 0 1.25rem;
    }

    .ti-spinner {
        width: 1.1rem;
        height: 1.1rem;
        border: 2px solid rgba(255, 255, 255, 0.4);
        border-top-color: #fff;
        border-radius: 50%;
        display: inline-block;
        vertical-align: -2px;
        margin-right: 0.4rem;
        animation: ti-spin 0.7s linear infinite;
    }

    @keyframes ti-spin {
        to {
            transform: rotate(360deg);
        }
    }

    .ti-part-card {
        border: 1.5px solid var(--ti-border);
        border-radius: calc(var(--ti-radius) - 4px);
        padding: 0.85rem 1rem;
        margin-bottom: 0.75rem;
    }

    .ti-part-checkbox {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.55rem;
        font-size: 0.85rem;
        color: var(--ti-muted);
    }

    @media (max-width: 480px) {
        .ti-card {
            padding: 1.15rem;
            border-radius: 0;
            box-shadow: none;
            border-left: none;
            border-right: none;
        }
    }
`;class ye extends Error{constructor(e,t,r=null){super(e),this.status=t,this.code=r}}class Fe{constructor(e,t){this.apiBase=e.replace(/\/$/,""),this.clientId=t}async request(e,t={}){const r=await fetch(`${this.apiBase}${e}`,{...t,headers:{Accept:"application/json","X-Client-Id":this.clientId,...t.body?{"Content-Type":"application/json"}:{},...t.headers}});if(r.status===429)throw new ye("Too many requests, please try again shortly.",429);const i=await r.json().catch(()=>null);if(!r.ok)throw new ye((i==null?void 0:i.message)??`Request failed (${r.status})`,r.status,(i==null?void 0:i.code)??null);return i==null?void 0:i.data}getProducts(){return this.request("/products")}getVariants(e){return this.request(`/products/${e}/variants`)}getParts(e){return this.request(`/parts?productId=${encodeURIComponent(e)}`)}getQuestionnaire(){return this.request("/questionnaires/trade-in")}calculate(e){return this.request("/calculate",{method:"POST",body:JSON.stringify(e)})}}const f=Object.freeze({DEVICE_SELECT:"DEVICE_SELECT",QUESTIONNAIRE:"QUESTIONNAIRE",PARTS_SELECT:"PARTS_SELECT",CONTACT:"CONTACT",RESULT:"RESULT",NOT_ELIGIBLE:"NOT_ELIGIBLE"});function $e(){return{step:f.DEVICE_SELECT,loading:!1,error:null,products:[],variants:[],selectedProductId:null,selectedVariantId:null,questionnaire:null,questionnaireStepIndex:0,answers:{},needsPartsSelection:!1,parts:[],partsWithValuesMap:{},repairedPartsBefore:[],customer:{name:"",email:"",phoneNumber:""},result:null,history:[]}}function Ge(s){var e,t;return((t=(e=s.questionnaire)==null?void 0:e.steps)==null?void 0:t[s.questionnaireStepIndex])??null}function Z(s){return[...s.history,{step:s.step,questionnaireStepIndex:s.questionnaireStepIndex}]}function je(s,e){var t,r;switch(e.type){case"LOADING":return{...s,loading:e.value,error:null};case"ERROR":return{...s,loading:!1,error:e.message};case"PRODUCTS_LOADED":return{...s,products:e.products};case"QUESTIONNAIRE_LOADED":return{...s,questionnaire:e.questionnaire};case"PARTS_LOADED":return{...s,parts:e.parts};case"SELECT_PRODUCT":return{...s,selectedProductId:e.productId,selectedVariantId:null,variants:[]};case"VARIANTS_LOADED":return{...s,variants:e.variants};case"SELECT_VARIANT":return{...s,selectedVariantId:e.variantId};case"GO_TO_QUESTIONNAIRE":return{...s,history:Z(s),step:f.QUESTIONNAIRE,questionnaireStepIndex:0};case"SET_ANSWER":return{...s,answers:{...s.answers,[e.key]:{value:e.value,checkboxes:[]}},...e.key==="repair_history"&&e.value!=="local"?{repairedPartsBefore:[],needsPartsSelection:!1}:{}};case"TOGGLE_CHECKBOX":{const i=s.answers[e.key]??{value:null,checkboxes:[]},n=e.checked?[...i.checkboxes,e.value]:i.checkboxes.filter(o=>o!==e.value);return{...s,answers:{...s.answers,[e.key]:{...i,checkboxes:n}}}}case"QUESTIONNAIRE_NEXT":{const i=Ge(s),n=s.answers[i.key];if(!n)return s;const o=i.options.find(h=>h.value===n.value),a=s.questionnaire.steps,l=s.questionnaireStepIndex>=a.length-1,c=Z(s);return(t=o==null?void 0:o.conditional_checkboxes)!=null&&t.length&&n.checkboxes.length===0?s:o!=null&&o.skip_to_contact?{...s,history:c,step:f.CONTACT}:o!=null&&o.hard_stop?{...s,history:c,step:f.NOT_ELIGIBLE}:o!=null&&o.triggers_parts_selection?{...s,history:c,needsPartsSelection:!0,step:f.PARTS_SELECT,questionnaireStepIndex:l?a.length:s.questionnaireStepIndex+1}:l?{...s,history:c,step:f.CONTACT}:{...s,history:c,questionnaireStepIndex:s.questionnaireStepIndex+1}}case"PARTS_DONE":{if(s.needsPartsSelection&&s.repairedPartsBefore.length===0)return s;const i=((r=s.questionnaire)==null?void 0:r.steps)??[],n=s.questionnaireStepIndex,o=Z(s);return n>=i.length?{...s,history:o,step:f.CONTACT}:{...s,history:o,step:f.QUESTIONNAIRE,questionnaireStepIndex:n}}case"SET_PART_VALUE":return{...s,partsWithValuesMap:{...s.partsWithValuesMap,[e.partId]:e.value}};case"SET_REPAIRED_PARTS_BEFORE":return{...s,repairedPartsBefore:e.partIds};case"BACK":{if(s.history.length===0)return s;const i=s.history[s.history.length-1];return{...s,step:i.step,questionnaireStepIndex:i.questionnaireStepIndex,history:s.history.slice(0,-1)}}case"UPDATE_CUSTOMER":return{...s,customer:{...s.customer,...e.customer}};case"RESULT_LOADED":return{...s,step:f.RESULT,result:e.result};case"RESTART":return $e();default:return s}}const We={"90+":98,"85-89":86,"80-84":81,below80:79};function v(s,e){var t;return(t=s.answers[e])==null?void 0:t.value}function z(s,e){var t;return((t=s.answers[e])==null?void 0:t.checkboxes)??[]}function Qe(s,e){const t=v(e,"power"),r=v(e,"repair_history"),i=v(e,"battery_health"),n=v(e,"screen_body"),o=v(e,"cosmetics"),a=v(e,"hardware"),l=v(e,"cameras"),c=v(e,"connectivity"),h=v(e,"biometrics"),d=z(e,"screen_body"),b=z(e,"hardware"),g=z(e,"cameras"),p=z(e,"connectivity"),A=o==="none"||!o?3:o==="light"?2:1;switch(s.type===null||s.type===void 0?null:Number(s.type)){case 0:return t==="yes"?1:0;case 1:return r==="local"?1:0;case 2:return We[i]??98;case 3:return n==="no"&&d.includes("Front Screen")?0:A;case 4:return n==="no"&&d.includes("Back Glass")?0:A;case 5:return a==="no"&&b.includes("Charging Port")?0:1;case 6:return a==="no"&&b.includes("Volume Buttons")?0:1;case 7:return a==="no"&&b.includes("Earpiece")?0:1;case 8:return a==="no"&&b.includes("Loudspeaker")?0:1;case 12:return l==="no"&&g.includes("Back Camera")?0:1;case 13:return l==="no"&&g.includes("Front Camera")?0:1;case 15:return a==="no"&&b.includes("Power Button")?0:1;case 17:return a==="no"&&b.includes("Vibration Motor")?0:1;case 20:case 21:return h==="yes"?1:0;case 23:return c==="no"&&p.includes("NFC")?0:1;case 24:return c==="no"&&p.includes("WiFi")?0:1;case 25:return c==="no"&&p.includes("Bluetooth")?0:1;default:return 1}}function ve(s){const e={},t=new Set(s.repairedPartsBefore.map(Number)),r=new Set([0,1,2]);for(const i of s.parts){const n=i.type===null||i.type===void 0?null:Number(i.type);if(n===null)continue;const o=Number(i.id),a=t.has(o)?0:Qe(i,s);e[String(i.id)]=a,n!==null&&!r.has(n)&&a===0&&t.add(o)}if(t.size>0){const i=s.parts.find(n=>Number(n.type)===1);i&&(e[String(i.id)]=1)}return{variantId:Number(s.selectedVariantId),customer:{name:s.customer.name.trim(),email:s.customer.email.trim(),phoneNumber:s.customer.phoneNumber.trim()},repairedPartsBefore:[...t],partsWithValuesMap:e}}function Ye(s,e,t){const r=s.products.filter(i=>{var n;return String(((n=i.brand)==null?void 0:n.name)??"Other").toLowerCase()!=="oppo"});return u`
        <p class="ti-eyebrow"><span>${t("trade-in")}</span></p>
        <h2 class="ti-title">${t("select-device")}</h2>
        <p class="ti-subtitle">${t("choose-device")}</p>
        ${s.error?u`<p class="ti-error">⚠ ${s.error}</p>`:null}

        <div class="ti-field">
            <label class="ti-label" for="ti-model">${t("model")}</label>
            <select
                id="ti-model"
                class="ti-select"
                .value=${s.selectedProductId??""}
                @change=${i=>e({type:"SELECT_PRODUCT",productId:i.target.value})}
            >
                <option value="" disabled selected>${t("choose-model")}</option>
                ${r.map(i=>{var n;return u`<option value=${i.id}>${(n=i.brand)!=null&&n.name?`${i.brand.name} `:""}${i.name}</option>`})}
            </select>
        </div>

        ${s.selectedProductId?u`
                  <div class="ti-field">
                          <label class="ti-label" for="ti-variant">${t("variant")}</label>
                      <select
                          id="ti-variant"
                          class="ti-select"
                          .value=${s.selectedVariantId??""}
                          @change=${i=>e({type:"SELECT_VARIANT",variantId:i.target.value})}
                      >
                          <option value="" disabled selected>${t("choose-variant")}</option>
                          ${s.variants.map(i=>u`<option value=${i.id}>${i.name}</option>`)}
                      </select>
                  </div>
              `:null}

        <div class="ti-actions">
            <span></span>
            <button
                class="ti-btn is-primary"
                ?disabled=${!s.selectedVariantId}
                @click=${()=>e({type:"GO_TO_QUESTIONNAIRE"})}
            >
                ${t("continue")}
            </button>
        </div>
    `}function Ke(s,e,t,r){var g;const i=((g=s.questionnaire)==null?void 0:g.steps)??[],n=i[s.questionnaireStepIndex];if(!n)return u`<p>${t("loading-questionnaire")}</p>`;const o=r(n),a=s.answers[n.key],l=o.options.find(p=>p.value===(a==null?void 0:a.value)),c=(l==null?void 0:l.conditional_checkboxes)??[],h=!!(a&&(!c.length||a.checkboxes.length>0));function d(p){e({type:"SET_ANSWER",key:n.key,value:p.value})}function b(p,A){e({type:"TOGGLE_CHECKBOX",key:n.key,value:p,checked:A})}return u`
        <div class="ti-progress-track">
            ${i.map((p,A)=>u`<div class="ti-progress-dot ${A<=s.questionnaireStepIndex?"is-active":""}"></div>`)}
        </div>
        <p class="ti-eyebrow">
            <span>${o.title}</span>
            <span>${t("step")} ${s.questionnaireStepIndex+1} ${t("of")} ${i.length}</span>
        </p>

        <h2 class="ti-title">${o.question}</h2>
        ${s.error?u`<p class="ti-error">⚠ ${s.error}</p>`:null}

        <div style="margin-top:1rem;">
            ${o.options.map(p=>u`
                    <label class="ti-option ${(a==null?void 0:a.value)===p.value?"is-active":""}">
                        <input
                            type="radio"
                            name=${n.key}
                            .checked=${(a==null?void 0:a.value)===p.value}
                            @change=${()=>d(p)}
                        />
                        ${p.label}
                    </label>
                `)}
        </div>
        ${c.length?u`
                  <div class="ti-checkbox-group">
                      ${c.map(p=>u`
                              <label>
                                  <input
                                      type="checkbox"
                                      .checked=${((a==null?void 0:a.checkboxes)??[]).includes(p.value)}
                                      @change=${A=>b(p.value,A.target.checked)}
                                  />
                                  ${p.label}
                              </label>
                          `)}
                  </div>
              `:null}

        <div class="ti-actions">
            <button class="ti-btn is-ghost" @click=${()=>e({type:"BACK"})}>← ${t("back")}</button>
            <button
                class="ti-btn is-primary"
                ?disabled=${!h}
                @click=${()=>e({type:"QUESTIONNAIRE_NEXT"})}
            >
                ${t("next")}
            </button>
        </div>
    `}function Xe(s,e,t){const r=s.parts.filter(n=>String(n.product_id)===String(s.selectedProductId)&&n.type!==null&&n.type!==void 0&&![0,1].includes(Number(n.type)));function i(n,o){const a=o?[...s.repairedPartsBefore,n]:s.repairedPartsBefore.filter(l=>l!==n);e({type:"SET_REPAIRED_PARTS_BEFORE",partIds:a})}return u`
        <p class="ti-eyebrow"><span>${t("repair-details")}</span></p>
        <h2 class="ti-title">${t("repaired-parts")}</h2>
        <p class="ti-subtitle">${t("repair-subtitle")}</p>
        ${s.error?u`<p class="ti-error">⚠ ${s.error}</p>`:null}

        ${r.length===0?u`<p class="ti-subtitle">${t("no-parts")}</p>`:null}

        ${r.map(n=>u`
                <div class="ti-part-card">
                    <label class="ti-label">${n.name}</label>
                    <label class="ti-part-checkbox">
                        <input
                            type="checkbox"
                            .checked=${s.repairedPartsBefore.some(o=>String(o)===String(n.id))}
                            @change=${o=>i(n.id,o.target.checked)}
                        />
                        ${t("replaced-part")}
                    </label>
                </div>
            `)}

        <div class="ti-actions">
            <button class="ti-btn is-ghost" @click=${()=>e({type:"BACK"})}>← ${t("back")}</button>
            <button
                class="ti-btn is-primary"
                ?disabled=${s.repairedPartsBefore.length===0}
                @click=${()=>e({type:"PARTS_DONE"})}
            >
                ${t("continue")}
            </button>
        </div>
    `}const Je=/^[^\s@]+@[^\s@]+\.[^\s@]+$/,Ze=/^(010|011|012|015)\d{8}$/;function et(s){var r,i,n;const e=((r=s.email)==null?void 0:r.trim())??"",t=((i=s.phoneNumber)==null?void 0:i.trim())??"";return!!((n=s.name)!=null&&n.trim())&&Je.test(e)&&Ze.test(t)}function tt(s,e,t,r){const{customer:i}=s;return u`
        <p class="ti-eyebrow"><span>${r("almost-done")}</span></p>
        <h2 class="ti-title">${r("details")}</h2>
        <p class="ti-subtitle">${r("contact-subtitle")}</p>
        ${s.error?u`<p class="ti-error">⚠ ${s.error}</p>`:null}

        <div class="ti-field">
            <label class="ti-label" for="ti-name">${r("full-name")}</label>
            <input
                id="ti-name"
                class="ti-input"
                type="text"
                .value=${i.name}
                @input=${n=>e({type:"UPDATE_CUSTOMER",customer:{name:n.target.value}})}
            />
        </div>

        <div class="ti-field">
            <label class="ti-label" for="ti-email">${r("email")}</label>
            <input
                id="ti-email"
                class="ti-input"
                type="email"
                .value=${i.email}
                @input=${n=>e({type:"UPDATE_CUSTOMER",customer:{email:n.target.value}})}
            />
        </div>

        <div class="ti-field">
            <label class="ti-label" for="ti-phone">${r("phone-number")}</label>
            <input
                id="ti-phone"
                class="ti-input"
                type="tel"
                .value=${i.phoneNumber}
                @input=${n=>e({type:"UPDATE_CUSTOMER",customer:{phoneNumber:n.target.value}})}
            />
        </div>

        <div class="ti-actions">
            <button class="ti-btn is-ghost" ?disabled=${s.loading} @click=${()=>e({type:"BACK"})}>← ${r("back")}</button>
            <button
                class="ti-btn is-primary"
                ?disabled=${s.loading||!et(i)}
                @click=${t}
            >
                ${s.loading?u`<span class="ti-spinner"></span>${r("calculating")}`:r("get-quote")}
            </button>
        </div>
    `}function it(s,e,t,r){const{result:i}=s;return u`
        <div class="ti-result">
            <p class="ti-eyebrow"><span>${r("offer")}</span></p>
            <h2 class="ti-title">${r("valuation")}</h2>
            <div class="ti-result-value">${i.finalPrice.toFixed(2)} ${r("currency")}</div>
            ${i.variantPrice!==void 0&&i.partsTotal!==void 0?u`<p class="ti-result-breakdown">
                    ${r("device-value")}: ${i.variantPrice.toFixed(2)} ${r("currency")} + ${r("parts-adjustment")}: ${i.partsTotal.toFixed(2)} ${r("currency")}
                </p>`:null}

            <div class="ti-actions">
                <button class="ti-btn is-secondary" @click=${t}>${r("decline")}</button>
                <button class="ti-btn is-primary" @click=${e}>${r("accept-offer")}</button>
            </div>
        </div>
    `}function rt(s,e){return u`
        <div class="ti-result">
            <p class="ti-eyebrow"><span>${e("result")}</span></p>
            <h2 class="ti-title">${e("not-eligible")}</h2>
            <p class="ti-subtitle">${e("not-eligible-subtitle")}</p>
            <div class="ti-actions">
                <span></span>
                <button class="ti-btn is-primary" @click=${()=>s({type:"RESTART"})}>${e("start-over")}</button>
            </div>
        </div>
    `}const ee={en:{"trade-in":"Trade-in valuation","select-device":"Select your device","choose-device":"Choose your model and storage to get started.",model:"Model","choose-model":"Choose a model",variant:"Storage / Variant","choose-variant":"Choose a variant",continue:"Continue",back:"Back",next:"Next",step:"Step",of:"of","almost-done":"Almost done",details:"Your details","contact-subtitle":"We'll use these to send your trade-in quote.","full-name":"Full name",email:"Email","phone-number":"Phone number",calculating:"Calculating...","get-quote":"Get my quote",offer:"Your offer",valuation:"Trade-in valuation",decline:"Decline","accept-offer":"Accept offer",result:"Result","not-eligible":"We're unable to provide a quote","not-eligible-subtitle":"Based on your answers, this device isn't eligible for trade-in right now.","start-over":"Start over","repair-details":"3rd-party repair details","repaired-parts":"Repaired parts","repair-subtitle":"You told us this device was repaired locally / by a 3rd party. Tell us which parts were replaced.","no-parts":"No parts found for this device.","replaced-part":"Replaced by a local / 3rd-party shop","device-value":"Device value","parts-adjustment":"Parts adjustment",currency:"EGP","loading-questionnaire":"Loading questionnaire...","generic-error":"Something went wrong.","error-missing-client":"This calculator is not configured correctly. The embed client ID is missing.","error-invalid-client":"This embed client ID is invalid or expired. Please ask the website owner to generate a new key from the vendor dashboard.","error-suspended-client":"This trade-in calculator is temporarily unavailable because the vendor account is suspended.","error-origin":"This calculator is not authorized to run on this website. Please contact the website owner.","error-rate-limit":"Too many requests were sent. Please wait a moment and try again.",questions:{power:{title:"Power & Functionality",question:"Is your device functional and able to turn on?",options:{yes:"Yes, it works perfectly",no:"No, it won't turn on"}},repair_history:{title:"Repair History",question:"Has your device been repaired before?",options:{never:"Never repaired",authorized:"Authorised Service",local:"Local / 3rd Party"}},battery_health:{title:"Battery Health",question:"What is the maximum capacity of your battery?",options:{"90+":"90% or higher","85-89":"85% - 89%","80-84":"80% - 84%",below80:"Below 80% / Service"}},screen_body:{title:"Screen & Body",question:"Is the screen and back glass completely intact with NO cracks?",options:{yes:"Yes, perfect condition",no:"No, there are cracks"},checkboxes:{"Front Screen":"Front Screen","Back Glass":"Back Glass"}},cosmetics:{title:"Cosmetics",question:"Are there any scratches on the body or screen?",options:{none:"No scratches (Mint)",light:"Light scratches",visible:"Visible / Deep"}},hardware:{title:"Hardware Check",question:"Do all buttons, speakers, and ports work properly?",options:{yes:"Yes, all working",no:"No, some issues"},checkboxes:{"Charging Port":"Charging Port","Volume Buttons":"Volume Buttons","Power Button":"Power Button",Earpiece:"Earpiece",Loudspeaker:"Loudspeaker","Vibration Motor":"Vibration Motor"}},cameras:{title:"Cameras",question:"Test your cameras. Do they work without spots or shaking?",options:{yes:"Yes, crystal clear",no:"No, I see issues"},checkboxes:{"Front Camera":"Front Camera","Back Camera":"Back Camera"}},connectivity:{title:"Connectivity",question:"Do Wi-Fi, Bluetooth, GPS, and NFC work?",options:{yes:"Yes, all connect",no:"No, connectivity issues"},checkboxes:{Network:"Network",WiFi:"Wi-Fi",Bluetooth:"Bluetooth",NFC:"NFC",GPS:"GPS"}},biometrics:{title:"Biometrics",question:"Does Face ID or Fingerprint sensor work properly?",options:{yes:"Yes, works fine",no:"No, not working"}}}},ar:{"trade-in":"تقييم الجهاز","select-device":"اختر جهازك","choose-device":"اختر موديل الجهاز والسعة للبدء.",model:"الموديل","choose-model":"اختر الموديل",variant:"السعة / الإصدار","choose-variant":"اختر الإصدار",continue:"متابعة",back:"رجوع",next:"التالي",step:"الخطوة",of:"من","almost-done":"أوشكت على الانتهاء",details:"بياناتك","contact-subtitle":"سنستخدم هذه البيانات لإرسال عرض الاستبدال الخاص بك.","full-name":"الاسم الكامل",email:"البريد الإلكتروني","phone-number":"رقم الهاتف",calculating:"جاري الحساب...","get-quote":"احصل على عرض السعر",offer:"عرضك",valuation:"تقييم الجهاز",decline:"رفض","accept-offer":"قبول العرض",result:"النتيجة","not-eligible":"لا يمكننا تقديم عرض سعر","not-eligible-subtitle":"بناءً على إجاباتك، هذا الجهاز غير مؤهل للاستبدال حالياً.","start-over":"البدء من جديد","repair-details":"تفاصيل الإصلاح الخارجي","repaired-parts":"الأجزاء التي تم إصلاحها","repair-subtitle":"ذكرت أن الجهاز تم إصلاحه محلياً أو لدى طرف ثالث. حدد الأجزاء التي تم استبدالها.","no-parts":"لا توجد أجزاء لهذا الجهاز.","replaced-part":"تم استبداله لدى محل إصلاح محلي أو طرف ثالث","device-value":"قيمة الجهاز","parts-adjustment":"تعديل الأجزاء",currency:"جنيه","loading-questionnaire":"جاري تحميل الأسئلة...","generic-error":"حدث خطأ ما.","error-missing-client":"لم يتم إعداد حاسبة الاستبدال بشكل صحيح. مفتاح العميل غير موجود.","error-invalid-client":"مفتاح العميل غير صحيح أو منتهي الصلاحية. يرجى مطالبة مسؤول الموقع بإنشاء مفتاح جديد من لوحة تحكم البائع.","error-suspended-client":"حاسبة الاستبدال غير متاحة مؤقتاً لأن حساب البائع موقوف.","error-origin":"هذه الحاسبة غير مصرح لها بالعمل على هذا الموقع. يرجى التواصل مع مسؤول الموقع.","error-rate-limit":"تم إرسال طلبات كثيرة. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.",questions:{power:{title:"الطاقة والوظائف",question:"هل الجهاز يعمل ويمكن تشغيله؟",options:{yes:"نعم، يعمل بشكل مثالي",no:"لا، لا يعمل"}},repair_history:{title:"سجل الإصلاح",question:"هل تم إصلاح الجهاز من قبل؟",options:{never:"لم يتم إصلاحه",authorized:"مركز خدمة معتمد",local:"إصلاح محلي / طرف ثالث"}},battery_health:{title:"صحة البطارية",question:"ما السعة القصوى لبطارية الجهاز؟",options:{"90+":"90% أو أكثر","85-89":"85% - 89%","80-84":"80% - 84%",below80:"أقل من 80% / تحتاج إلى خدمة"}},screen_body:{title:"الشاشة والهيكل",question:"هل الشاشة والزجاج الخلفي سليمان تماماً وبدون كسور؟",options:{yes:"نعم، بحالة ممتازة",no:"لا، توجد كسور"},checkboxes:{"Front Screen":"الشاشة الأمامية","Back Glass":"الزجاج الخلفي"}},cosmetics:{title:"المظهر الخارجي",question:"هل توجد خدوش على الهيكل أو الشاشة؟",options:{none:"لا توجد خدوش (كالجديد)",light:"خدوش خفيفة",visible:"خدوش واضحة / عميقة"}},hardware:{title:"فحص الأجهزة",question:"هل تعمل الأزرار والسماعات والمنافذ بشكل صحيح؟",options:{yes:"نعم، كلها تعمل",no:"لا، توجد بعض المشاكل"},checkboxes:{"Charging Port":"منفذ الشحن","Volume Buttons":"أزرار الصوت","Power Button":"زر التشغيل",Earpiece:"سماعة المكالمات",Loudspeaker:"السماعة الخارجية","Vibration Motor":"محرك الاهتزاز"}},cameras:{title:"الكاميرات",question:"اختبر الكاميرات. هل تعمل بدون بقع أو اهتزاز؟",options:{yes:"نعم، الصورة واضحة",no:"لا، توجد مشاكل"},checkboxes:{"Front Camera":"الكاميرا الأمامية","Back Camera":"الكاميرا الخلفية"}},connectivity:{title:"الاتصال",question:"هل تعمل شبكة الهاتف والواي فاي والبلوتوث وGPS وNFC؟",options:{yes:"نعم، كلها تعمل",no:"لا، توجد مشاكل في الاتصال"},checkboxes:{Network:"الشبكة",WiFi:"الواي فاي",Bluetooth:"البلوتوث",NFC:"NFC",GPS:"GPS"}},biometrics:{title:"المقاييس الحيوية",question:"هل تعمل بصمة الوجه أو بصمة الإصبع بشكل صحيح؟",options:{yes:"نعم، تعمل جيداً",no:"لا، لا تعمل"}}}}};function M(s){return String(s||"en").toLowerCase().startsWith("ar")?"ar":"en"}function _e(s){const e=ee[M(s)];return t=>e[t]??ee.en[t]??t}function st(s,e){const t=ee[M(e)].questions[s.key];return t?{...s,title:t.title,question:t.question,options:s.options.map(r=>{var i,n;return{...r,label:((i=t.options)==null?void 0:i[r.value])??r.label,conditional_checkboxes:(n=r.conditional_checkboxes)==null?void 0:n.map(o=>{var a;return{...o,label:((a=t.checkboxes)==null?void 0:a[o.value])??o.label}})}})}:s}function nt(s){return M(s)==="ar"}class F extends B{constructor(){super();G(this,"dispatch",t=>{this._state=je(this._state,t),this.requestUpdate(),t.type==="SELECT_PRODUCT"&&this._loadVariants(t.productId),t.type==="GO_TO_QUESTIONNAIRE"&&this._state.selectedProductId&&this._loadParts(this._state.selectedProductId)});this.apiBase="",this.clientId="",this.primaryColor="",this.language="en",this.lang="",this._state=$e()}connectedCallback(){super.connectedCallback(),this._ensureFontLoaded(),this._api=new Fe(this.apiBase,this.clientId),this._loadInitialData()}_ensureFontLoaded(){const t="trade-in-widget-ibm-plex-sans-arabic";if(document.getElementById(t))return;const r=document.createElement("link");r.rel="preconnect",r.href="https://fonts.googleapis.com",document.head.appendChild(r);const i=document.createElement("link");i.id=t,i.rel="stylesheet",i.href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap",document.head.appendChild(i)}attributeChangedCallback(t,r,i){super.attributeChangedCallback(t,r,i),t==="primary-color"&&i&&this.style.setProperty("--ti-primary",i),(t==="language"||t==="lang")&&r!==i&&this.requestUpdate()}async _loadInitialData(){this.dispatch({type:"LOADING",value:!0});try{const[t,r]=await Promise.all([this._api.getProducts(),this._api.getQuestionnaire()]);this.dispatch({type:"PRODUCTS_LOADED",products:t}),this.dispatch({type:"QUESTIONNAIRE_LOADED",questionnaire:r})}catch(t){this.dispatch({type:"ERROR",message:this._friendlyError(t)})}finally{this.dispatch({type:"LOADING",value:!1})}}async _loadVariants(t){this.dispatch({type:"LOADING",value:!0});try{const r=await this._api.getVariants(t);this.dispatch({type:"VARIANTS_LOADED",variants:r})}catch(r){this.dispatch({type:"ERROR",message:this._friendlyError(r)})}finally{this.dispatch({type:"LOADING",value:!1})}}async _loadParts(t){this.dispatch({type:"LOADING",value:!0});try{const r=await this._api.getParts(t);this.dispatch({type:"PARTS_LOADED",parts:r})}catch(r){this.dispatch({type:"ERROR",message:this._friendlyError(r)})}finally{this.dispatch({type:"LOADING",value:!1})}}async _submitCalculation(){this.dispatch({type:"LOADING",value:!0});try{const t=ve(this._state),r=await this._api.calculate(t);this.dispatch({type:"RESULT_LOADED",result:r})}catch(t){this.dispatch({type:"ERROR",message:this._friendlyError(t)})}finally{this.dispatch({type:"LOADING",value:!1})}}_friendlyError(t){const r=M(this.getAttribute("language")||this.getAttribute("lang")||"en"),i=_e(r),n={missing_client_id:"error-missing-client",invalid_client_id:"error-invalid-client",suspended_vendor:"error-suspended-client",origin_not_allowed:"error-origin"};return(t==null?void 0:t.status)===429?i("error-rate-limit"):i(n[t==null?void 0:t.code]??"generic-error")}_emit(t,r){this.dispatchEvent(new CustomEvent(t,{detail:r,bubbles:!0,composed:!0}));const i=t==="trade-in:accepted"?"onaccepted":t==="trade-in:rejected"?"onrejected":null;i&&this.dispatchEvent(new CustomEvent(i,{detail:r,bubbles:!0,composed:!0}))}render(){const t=this._state,r=M(this.getAttribute("language")||this.getAttribute("lang")||"en"),i=_e(r),n=a=>st(a,r);let o;switch(t.step){case f.DEVICE_SELECT:o=Ye(t,this.dispatch,i);break;case f.QUESTIONNAIRE:o=Ke(t,this.dispatch,i,n);break;case f.PARTS_SELECT:o=Xe(t,this.dispatch,i);break;case f.CONTACT:o=tt(t,this.dispatch,()=>this._submitCalculation(),i);break;case f.RESULT:o=it(t,()=>this._emit("trade-in:accepted",{result:t.result,payload:ve(t)}),()=>this._emit("trade-in:rejected",{result:t.result}),i);break;case f.NOT_ELIGIBLE:o=rt(this.dispatch,i);break;default:o=u`<p>${i("generic-error")}</p>`}return u`<div class="ti-card" dir=${nt(r)?"rtl":"ltr"}>${o}</div>`}}return G(F,"styles",ze),G(F,"properties",{apiBase:{attribute:"api-base",type:String},clientId:{attribute:"client-id",type:String},primaryColor:{attribute:"primary-color",type:String},language:{attribute:"language",type:String},lang:{attribute:"lang",type:String}}),customElements.define("trade-in-calculator",F),$.TradeInCalculator=F,Object.defineProperty($,Symbol.toStringTag,{value:"Module"}),$}({});
