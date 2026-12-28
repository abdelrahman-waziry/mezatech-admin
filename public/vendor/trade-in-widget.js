var TradeInCalculator=function(_){"use strict";var Kt=Object.defineProperty;var Jt=(_,y,S)=>y in _?Kt(_,y,{enumerable:!0,configurable:!0,writable:!0,value:S}):_[y]=S;var A=(_,y,S)=>Jt(_,typeof y!="symbol"?y+"":y,S);/**
 * @license
 * Copyright 2019 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */var Fe;const y=globalThis,S=y.ShadowRoot&&(y.ShadyCSS===void 0||y.ShadyCSS.nativeShadow)&&"adoptedStyleSheets"in Document.prototype&&"replace"in CSSStyleSheet.prototype,re=Symbol(),ge=new WeakMap;let be=class{constructor(e,t,i){if(this._$cssResult$=!0,i!==re)throw Error("CSSResult is not constructable. Use `unsafeCSS` or `css` instead.");this.cssText=e,this.t=t}get styleSheet(){let e=this.o;const t=this.t;if(S&&e===void 0){const i=t!==void 0&&t.length===1;i&&(e=ge.get(t)),e===void 0&&((this.o=e=new CSSStyleSheet).replaceSync(this.cssText),i&&ge.set(t,e))}return e}toString(){return this.cssText}};const ze=r=>new be(typeof r=="string"?r:r+"",void 0,re),je=(r,...e)=>{const t=r.length===1?r[0]:e.reduce((i,s,n)=>i+(o=>{if(o._$cssResult$===!0)return o.cssText;if(typeof o=="number")return o;throw Error("Value passed to 'css' function must be a 'css' function result: "+o+". Use 'unsafeCSS' to pass non-literal values, but take care to ensure page security.")})(s)+r[n+1],r[0]);return new be(t,r,re)},Ge=(r,e)=>{if(S)r.adoptedStyleSheets=e.map(t=>t instanceof CSSStyleSheet?t:t.styleSheet);else for(const t of e){const i=document.createElement("style"),s=y.litNonce;s!==void 0&&i.setAttribute("nonce",s),i.textContent=t.cssText,r.appendChild(i)}},ye=S?r=>r:r=>r instanceof CSSStyleSheet?(e=>{let t="";for(const i of e.cssRules)t+=i.cssText;return ze(t)})(r):r;/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const{is:We,defineProperty:Qe,getOwnPropertyDescriptor:Ye,getOwnPropertyNames:Ke,getOwnPropertySymbols:Je,getPrototypeOf:Xe}=Object,E=globalThis,ve=E.trustedTypes,Ze=ve?ve.emptyScript:"",ie=E.reactiveElementPolyfillSupport,q=(r,e)=>r,se={toAttribute(r,e){switch(e){case Boolean:r=r?Ze:null;break;case Object:case Array:r=r==null?r:JSON.stringify(r)}return r},fromAttribute(r,e){let t=r;switch(e){case Boolean:t=r!==null;break;case Number:t=r===null?null:Number(r);break;case Object:case Array:try{t=JSON.parse(r)}catch{t=null}}return t}},_e=(r,e)=>!We(r,e),$e={attribute:!0,type:String,converter:se,reflect:!1,useDefault:!1,hasChanged:_e};Symbol.metadata??(Symbol.metadata=Symbol("metadata")),E.litPropertyMetadata??(E.litPropertyMetadata=new WeakMap);let N=class extends HTMLElement{static addInitializer(e){this._$Ei(),(this.l??(this.l=[])).push(e)}static get observedAttributes(){return this.finalize(),this._$Eh&&[...this._$Eh.keys()]}static createProperty(e,t=$e){if(t.state&&(t.attribute=!1),this._$Ei(),this.prototype.hasOwnProperty(e)&&((t=Object.create(t)).wrapped=!0),this.elementProperties.set(e,t),!t.noAccessor){const i=Symbol(),s=this.getPropertyDescriptor(e,i,t);s!==void 0&&Qe(this.prototype,e,s)}}static getPropertyDescriptor(e,t,i){const{get:s,set:n}=Ye(this.prototype,e)??{get(){return this[t]},set(o){this[t]=o}};return{get:s,set(o){const a=s==null?void 0:s.call(this);n==null||n.call(this,o),this.requestUpdate(e,a,i)},configurable:!0,enumerable:!0}}static getPropertyOptions(e){return this.elementProperties.get(e)??$e}static _$Ei(){if(this.hasOwnProperty(q("elementProperties")))return;const e=Xe(this);e.finalize(),e.l!==void 0&&(this.l=[...e.l]),this.elementProperties=new Map(e.elementProperties)}static finalize(){if(this.hasOwnProperty(q("finalized")))return;if(this.finalized=!0,this._$Ei(),this.hasOwnProperty(q("properties"))){const t=this.properties,i=[...Ke(t),...Je(t)];for(const s of i)this.createProperty(s,t[s])}const e=this[Symbol.metadata];if(e!==null){const t=litPropertyMetadata.get(e);if(t!==void 0)for(const[i,s]of t)this.elementProperties.set(i,s)}this._$Eh=new Map;for(const[t,i]of this.elementProperties){const s=this._$Eu(t,i);s!==void 0&&this._$Eh.set(s,t)}this.elementStyles=this.finalizeStyles(this.styles)}static finalizeStyles(e){const t=[];if(Array.isArray(e)){const i=new Set(e.flat(1/0).reverse());for(const s of i)t.unshift(ye(s))}else e!==void 0&&t.push(ye(e));return t}static _$Eu(e,t){const i=t.attribute;return i===!1?void 0:typeof i=="string"?i:typeof e=="string"?e.toLowerCase():void 0}constructor(){super(),this._$Ep=void 0,this.isUpdatePending=!1,this.hasUpdated=!1,this._$Em=null,this._$Ev()}_$Ev(){var e;this._$ES=new Promise(t=>this.enableUpdating=t),this._$AL=new Map,this._$E_(),this.requestUpdate(),(e=this.constructor.l)==null||e.forEach(t=>t(this))}addController(e){var t;(this._$EO??(this._$EO=new Set)).add(e),this.renderRoot!==void 0&&this.isConnected&&((t=e.hostConnected)==null||t.call(e))}removeController(e){var t;(t=this._$EO)==null||t.delete(e)}_$E_(){const e=new Map,t=this.constructor.elementProperties;for(const i of t.keys())this.hasOwnProperty(i)&&(e.set(i,this[i]),delete this[i]);e.size>0&&(this._$Ep=e)}createRenderRoot(){const e=this.shadowRoot??this.attachShadow(this.constructor.shadowRootOptions);return Ge(e,this.constructor.elementStyles),e}connectedCallback(){var e;this.renderRoot??(this.renderRoot=this.createRenderRoot()),this.enableUpdating(!0),(e=this._$EO)==null||e.forEach(t=>{var i;return(i=t.hostConnected)==null?void 0:i.call(t)})}enableUpdating(e){}disconnectedCallback(){var e;(e=this._$EO)==null||e.forEach(t=>{var i;return(i=t.hostDisconnected)==null?void 0:i.call(t)})}attributeChangedCallback(e,t,i){this._$AK(e,i)}_$ET(e,t){var n;const i=this.constructor.elementProperties.get(e),s=this.constructor._$Eu(e,i);if(s!==void 0&&i.reflect===!0){const o=(((n=i.converter)==null?void 0:n.toAttribute)!==void 0?i.converter:se).toAttribute(t,i.type);this._$Em=e,o==null?this.removeAttribute(s):this.setAttribute(s,o),this._$Em=null}}_$AK(e,t){var n,o;const i=this.constructor,s=i._$Eh.get(e);if(s!==void 0&&this._$Em!==s){const a=i.getPropertyOptions(s),l=typeof a.converter=="function"?{fromAttribute:a.converter}:((n=a.converter)==null?void 0:n.fromAttribute)!==void 0?a.converter:se;this._$Em=s;const c=l.fromAttribute(t,a.type);this[s]=c??((o=this._$Ej)==null?void 0:o.get(s))??c,this._$Em=null}}requestUpdate(e,t,i,s=!1,n){var o;if(e!==void 0){const a=this.constructor;if(s===!1&&(n=this[e]),i??(i=a.getPropertyOptions(e)),!((i.hasChanged??_e)(n,t)||i.useDefault&&i.reflect&&n===((o=this._$Ej)==null?void 0:o.get(e))&&!this.hasAttribute(a._$Eu(e,i))))return;this.C(e,t,i)}this.isUpdatePending===!1&&(this._$ES=this._$EP())}C(e,t,{useDefault:i,reflect:s,wrapped:n},o){i&&!(this._$Ej??(this._$Ej=new Map)).has(e)&&(this._$Ej.set(e,o??t??this[e]),n!==!0||o!==void 0)||(this._$AL.has(e)||(this.hasUpdated||i||(t=void 0),this._$AL.set(e,t)),s===!0&&this._$Em!==e&&(this._$Eq??(this._$Eq=new Set)).add(e))}async _$EP(){this.isUpdatePending=!0;try{await this._$ES}catch(t){Promise.reject(t)}const e=this.scheduleUpdate();return e!=null&&await e,!this.isUpdatePending}scheduleUpdate(){return this.performUpdate()}performUpdate(){var i;if(!this.isUpdatePending)return;if(!this.hasUpdated){if(this.renderRoot??(this.renderRoot=this.createRenderRoot()),this._$Ep){for(const[n,o]of this._$Ep)this[n]=o;this._$Ep=void 0}const s=this.constructor.elementProperties;if(s.size>0)for(const[n,o]of s){const{wrapped:a}=o,l=this[n];a!==!0||this._$AL.has(n)||l===void 0||this.C(n,void 0,o,l)}}let e=!1;const t=this._$AL;try{e=this.shouldUpdate(t),e?(this.willUpdate(t),(i=this._$EO)==null||i.forEach(s=>{var n;return(n=s.hostUpdate)==null?void 0:n.call(s)}),this.update(t)):this._$EM()}catch(s){throw e=!1,this._$EM(),s}e&&this._$AE(t)}willUpdate(e){}_$AE(e){var t;(t=this._$EO)==null||t.forEach(i=>{var s;return(s=i.hostUpdated)==null?void 0:s.call(i)}),this.hasUpdated||(this.hasUpdated=!0,this.firstUpdated(e)),this.updated(e)}_$EM(){this._$AL=new Map,this.isUpdatePending=!1}get updateComplete(){return this.getUpdateComplete()}getUpdateComplete(){return this._$ES}shouldUpdate(e){return!0}update(e){this._$Eq&&(this._$Eq=this._$Eq.forEach(t=>this._$ET(t,this[t]))),this._$EM()}updated(e){}firstUpdated(e){}};N.elementStyles=[],N.shadowRootOptions={mode:"open"},N[q("elementProperties")]=new Map,N[q("finalized")]=new Map,ie==null||ie({ReactiveElement:N}),(E.reactiveElementVersions??(E.reactiveElementVersions=[])).push("2.1.2");/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const D=globalThis,Se=r=>r,j=D.trustedTypes,Ee=j?j.createPolicy("lit-html",{createHTML:r=>r}):void 0,we="$lit$",w=`lit$${Math.random().toFixed(9).slice(2)}$`,Ae="?"+w,et=`<${Ae}>`,x=document,U=()=>x.createComment(""),L=r=>r===null||typeof r!="object"&&typeof r!="function",ne=Array.isArray,tt=r=>ne(r)||typeof(r==null?void 0:r[Symbol.iterator])=="function",oe=`[ 	
\f\r]`,B=/<(?:(!--|\/[^a-zA-Z])|(\/?[a-zA-Z][^>\s]*)|(\/?$))/g,xe=/-->/g,Ce=/>/g,C=RegExp(`>|${oe}(?:([^\\s"'>=/]+)(${oe}*=${oe}*(?:[^ 	
\f\r"'\`<>=]|("|')|))|$)`,"g"),Te=/'/g,ke=/"/g,Pe=/^(?:script|style|textarea|title)$/i,rt=r=>(e,...t)=>({_$litType$:r,strings:e,values:t}),p=rt(1),R=Symbol.for("lit-noChange"),u=Symbol.for("lit-nothing"),Ie=new WeakMap,T=x.createTreeWalker(x,129);function Ne(r,e){if(!ne(r)||!r.hasOwnProperty("raw"))throw Error("invalid template strings array");return Ee!==void 0?Ee.createHTML(e):e}const it=(r,e)=>{const t=r.length-1,i=[];let s,n=e===2?"<svg>":e===3?"<math>":"",o=B;for(let a=0;a<t;a++){const l=r[a];let c,h,d=-1,m=0;for(;m<l.length&&(o.lastIndex=m,h=o.exec(l),h!==null);)m=o.lastIndex,o===B?h[1]==="!--"?o=xe:h[1]!==void 0?o=Ce:h[2]!==void 0?(Pe.test(h[2])&&(s=RegExp("</"+h[2],"g")),o=C):h[3]!==void 0&&(o=C):o===C?h[0]===">"?(o=s??B,d=-1):h[1]===void 0?d=-2:(d=o.lastIndex-h[2].length,c=h[1],o=h[3]===void 0?C:h[3]==='"'?ke:Te):o===ke||o===Te?o=C:o===xe||o===Ce?o=B:(o=C,s=void 0);const g=o===C&&r[a+1].startsWith("/>")?" ":"";n+=o===B?l+et:d>=0?(i.push(c),l.slice(0,d)+we+l.slice(d)+w+g):l+w+(d===-2?a:g)}return[Ne(r,n+(r[t]||"<?>")+(e===2?"</svg>":e===3?"</math>":"")),i]};class H{constructor({strings:e,_$litType$:t},i){let s;this.parts=[];let n=0,o=0;const a=e.length-1,l=this.parts,[c,h]=it(e,t);if(this.el=H.createElement(c,i),T.currentNode=this.el.content,t===2||t===3){const d=this.el.content.firstChild;d.replaceWith(...d.childNodes)}for(;(s=T.nextNode())!==null&&l.length<a;){if(s.nodeType===1){if(s.hasAttributes())for(const d of s.getAttributeNames())if(d.endsWith(we)){const m=h[o++],g=s.getAttribute(d).split(w),b=/([.?@])?(.*)/.exec(m);l.push({type:1,index:n,name:b[2],strings:g,ctor:b[1]==="."?nt:b[1]==="?"?ot:b[1]==="@"?at:G}),s.removeAttribute(d)}else d.startsWith(w)&&(l.push({type:6,index:n}),s.removeAttribute(d));if(Pe.test(s.tagName)){const d=s.textContent.split(w),m=d.length-1;if(m>0){s.textContent=j?j.emptyScript:"";for(let g=0;g<m;g++)s.append(d[g],U()),T.nextNode(),l.push({type:2,index:++n});s.append(d[m],U())}}}else if(s.nodeType===8)if(s.data===Ae)l.push({type:2,index:n});else{let d=-1;for(;(d=s.data.indexOf(w,d+1))!==-1;)l.push({type:7,index:n}),d+=w.length-1}n++}}static createElement(e,t){const i=x.createElement("template");return i.innerHTML=e,i}}function O(r,e,t=r,i){var o,a;if(e===R)return e;let s=i!==void 0?(o=t._$Co)==null?void 0:o[i]:t._$Cl;const n=L(e)?void 0:e._$litDirective$;return(s==null?void 0:s.constructor)!==n&&((a=s==null?void 0:s._$AO)==null||a.call(s,!1),n===void 0?s=void 0:(s=new n(r),s._$AT(r,t,i)),i!==void 0?(t._$Co??(t._$Co=[]))[i]=s:t._$Cl=s),s!==void 0&&(e=O(r,s._$AS(r,e.values),s,i)),e}class st{constructor(e,t){this._$AV=[],this._$AN=void 0,this._$AD=e,this._$AM=t}get parentNode(){return this._$AM.parentNode}get _$AU(){return this._$AM._$AU}u(e){const{el:{content:t},parts:i}=this._$AD,s=((e==null?void 0:e.creationScope)??x).importNode(t,!0);T.currentNode=s;let n=T.nextNode(),o=0,a=0,l=i[0];for(;l!==void 0;){if(o===l.index){let c;l.type===2?c=new M(n,n.nextSibling,this,e):l.type===1?c=new l.ctor(n,l.name,l.strings,this,e):l.type===6&&(c=new lt(n,this,e)),this._$AV.push(c),l=i[++a]}o!==(l==null?void 0:l.index)&&(n=T.nextNode(),o++)}return T.currentNode=x,s}p(e){let t=0;for(const i of this._$AV)i!==void 0&&(i.strings!==void 0?(i._$AI(e,i,t),t+=i.strings.length-2):i._$AI(e[t])),t++}}class M{get _$AU(){var e;return((e=this._$AM)==null?void 0:e._$AU)??this._$Cv}constructor(e,t,i,s){this.type=2,this._$AH=u,this._$AN=void 0,this._$AA=e,this._$AB=t,this._$AM=i,this.options=s,this._$Cv=(s==null?void 0:s.isConnected)??!0}get parentNode(){let e=this._$AA.parentNode;const t=this._$AM;return t!==void 0&&(e==null?void 0:e.nodeType)===11&&(e=t.parentNode),e}get startNode(){return this._$AA}get endNode(){return this._$AB}_$AI(e,t=this){e=O(this,e,t),L(e)?e===u||e==null||e===""?(this._$AH!==u&&this._$AR(),this._$AH=u):e!==this._$AH&&e!==R&&this._(e):e._$litType$!==void 0?this.$(e):e.nodeType!==void 0?this.T(e):tt(e)?this.k(e):this._(e)}O(e){return this._$AA.parentNode.insertBefore(e,this._$AB)}T(e){this._$AH!==e&&(this._$AR(),this._$AH=this.O(e))}_(e){this._$AH!==u&&L(this._$AH)?this._$AA.nextSibling.data=e:this.T(x.createTextNode(e)),this._$AH=e}$(e){var n;const{values:t,_$litType$:i}=e,s=typeof i=="number"?this._$AC(e):(i.el===void 0&&(i.el=H.createElement(Ne(i.h,i.h[0]),this.options)),i);if(((n=this._$AH)==null?void 0:n._$AD)===s)this._$AH.p(t);else{const o=new st(s,this),a=o.u(this.options);o.p(t),this.T(a),this._$AH=o}}_$AC(e){let t=Ie.get(e.strings);return t===void 0&&Ie.set(e.strings,t=new H(e)),t}k(e){ne(this._$AH)||(this._$AH=[],this._$AR());const t=this._$AH;let i,s=0;for(const n of e)s===t.length?t.push(i=new M(this.O(U()),this.O(U()),this,this.options)):i=t[s],i._$AI(n),s++;s<t.length&&(this._$AR(i&&i._$AB.nextSibling,s),t.length=s)}_$AR(e=this._$AA.nextSibling,t){var i;for((i=this._$AP)==null?void 0:i.call(this,!1,!0,t);e!==this._$AB;){const s=Se(e).nextSibling;Se(e).remove(),e=s}}setConnected(e){var t;this._$AM===void 0&&(this._$Cv=e,(t=this._$AP)==null||t.call(this,e))}}class G{get tagName(){return this.element.tagName}get _$AU(){return this._$AM._$AU}constructor(e,t,i,s,n){this.type=1,this._$AH=u,this._$AN=void 0,this.element=e,this.name=t,this._$AM=s,this.options=n,i.length>2||i[0]!==""||i[1]!==""?(this._$AH=Array(i.length-1).fill(new String),this.strings=i):this._$AH=u}_$AI(e,t=this,i,s){const n=this.strings;let o=!1;if(n===void 0)e=O(this,e,t,0),o=!L(e)||e!==this._$AH&&e!==R,o&&(this._$AH=e);else{const a=e;let l,c;for(e=n[0],l=0;l<n.length-1;l++)c=O(this,a[i+l],t,l),c===R&&(c=this._$AH[l]),o||(o=!L(c)||c!==this._$AH[l]),c===u?e=u:e!==u&&(e+=(c??"")+n[l+1]),this._$AH[l]=c}o&&!s&&this.j(e)}j(e){e===u?this.element.removeAttribute(this.name):this.element.setAttribute(this.name,e??"")}}class nt extends G{constructor(){super(...arguments),this.type=3}j(e){this.element[this.name]=e===u?void 0:e}}class ot extends G{constructor(){super(...arguments),this.type=4}j(e){this.element.toggleAttribute(this.name,!!e&&e!==u)}}class at extends G{constructor(e,t,i,s,n){super(e,t,i,s,n),this.type=5}_$AI(e,t=this){if((e=O(this,e,t,0)??u)===R)return;const i=this._$AH,s=e===u&&i!==u||e.capture!==i.capture||e.once!==i.once||e.passive!==i.passive,n=e!==u&&(i===u||s);s&&this.element.removeEventListener(this.name,this,i),n&&this.element.addEventListener(this.name,this,e),this._$AH=e}handleEvent(e){var t;typeof this._$AH=="function"?this._$AH.call(((t=this.options)==null?void 0:t.host)??this.element,e):this._$AH.handleEvent(e)}}class lt{constructor(e,t,i){this.element=e,this.type=6,this._$AN=void 0,this._$AM=t,this.options=i}get _$AU(){return this._$AM._$AU}_$AI(e){O(this,e)}}const ae=D.litHtmlPolyfillSupport;ae==null||ae(H,M),(D.litHtmlVersions??(D.litHtmlVersions=[])).push("3.3.3");const ct=(r,e,t)=>{const i=(t==null?void 0:t.renderBefore)??e;let s=i._$litPart$;if(s===void 0){const n=(t==null?void 0:t.renderBefore)??null;i._$litPart$=s=new M(e.insertBefore(U(),n),n,void 0,t??{})}return s._$AI(r),s};/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const k=globalThis;let V=class extends N{constructor(){super(...arguments),this.renderOptions={host:this},this._$Do=void 0}createRenderRoot(){var t;const e=super.createRenderRoot();return(t=this.renderOptions).renderBefore??(t.renderBefore=e.firstChild),e}update(e){const t=this.render();this.hasUpdated||(this.renderOptions.isConnected=this.isConnected),super.update(e),this._$Do=ct(t,this.renderRoot,this.renderOptions)}connectedCallback(){var e;super.connectedCallback(),(e=this._$Do)==null||e.setConnected(!0)}disconnectedCallback(){var e;super.disconnectedCallback(),(e=this._$Do)==null||e.setConnected(!1)}render(){return R}};V._$litElement$=!0,V.finalized=!0,(Fe=k.litElementHydrateSupport)==null||Fe.call(k,{LitElement:V});const le=k.litElementPolyfillSupport;le==null||le({LitElement:V}),(k.litElementVersions??(k.litElementVersions=[])).push("4.2.2");/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const dt=r=>(...e)=>({_$litDirective$:r,values:e});let ut=class{constructor(e){}get _$AU(){return this._$AM._$AU}_$AT(e,t,i){this._$Ct=e,this._$AM=t,this._$Ci=i}_$AS(e,t){return this.update(e,t)}update(e,t){return this.render(...t)}};/**
 * @license
 * Copyright 2020 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const pt={},ht=(r,e=pt)=>r._$AH=e;/**
 * @license
 * Copyright 2021 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */const mt=dt(class extends ut{constructor(){super(...arguments),this.key=u}render(r,e){return this.key=r,e}update(r,[e,t]){return e!==this.key&&(ht(r),this.key=e),t}}),ft=je`
    :host {
        display: block;
        width: 100%;
        box-sizing: border-box;
        font-family: var(--ti-font, 'IBM Plex Sans Arabic', sans-serif);
        --ti-primary: #2563eb;
        --ti-bg: #ffffff;
        --ti-text: #111827;
        --ti-danger: #b91c1c;
        --ti-radius: 14px;
        --ti-padding: 1.5rem;
        --ti-max-width: 480px;
        --ti-shadow: 0 8px 24px rgba(17, 24, 39, 0.08);
        /* derived, so a custom background and text colour stay consistent */
        --ti-muted: color-mix(in srgb, var(--ti-text) 65%, var(--ti-bg));
        --ti-border: color-mix(in srgb, var(--ti-text) 14%, var(--ti-bg));
        --ti-surface: color-mix(in srgb, var(--ti-primary) 8%, var(--ti-bg));
        /* the brand colour, pulled towards the text colour so it stays legible as text */
        --_ti-accent-text: color-mix(in srgb, var(--ti-primary) 60%, var(--ti-text));
    }

    :host([hidden]) {
        display: none;
    }

    :host([theme='dark']) {
        color-scheme: dark;
        --ti-bg: #111827;
        --ti-text: #f9fafb;
        --ti-danger: #fca5a5;
        --ti-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
    }

    @media (prefers-color-scheme: dark) {
        :host([theme='auto']) {
            color-scheme: dark;
            --ti-bg: #111827;
            --ti-text: #f9fafb;
            --ti-danger: #fca5a5;
            --ti-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
        }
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
        padding: var(--ti-padding);
        max-width: var(--ti-max-width);
        margin: 0 auto;
        box-shadow: var(--ti-shadow);
        line-height: 1.5;
    }

    ::slotted([slot='header']) {
        display: block;
        margin-bottom: 1.25rem;
    }

    .ti-step {
        animation: ti-fade-in 0.2s ease;
    }

    p {
        margin: 0;
    }

    .ti-sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    :is(button, .ti-option input):focus-visible {
        outline: 2px solid var(--_ti-accent-text);
        outline-offset: 2px;
    }

    /* letter-spacing breaks the joins between Arabic letters */
    .ti-card[dir='rtl'] * {
        letter-spacing: normal;
    }

    .ti-card[dir='rtl'] .ti-arrow {
        display: inline-block;
        transform: scaleX(-1);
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
        text-wrap: balance;
    }

    .ti-title:focus {
        outline: none;
    }

    .ti-subtitle {
        color: var(--ti-muted);
        font-size: 0.9rem;
        margin: 0 0 1.25rem;
    }

    .ti-progress {
        height: 5px;
        border-radius: 999px;
        background: var(--ti-border);
        margin-bottom: 1.25rem;
        overflow: hidden;
    }

    .ti-progress-bar {
        height: 100%;
        border-radius: inherit;
        background: var(--ti-primary);
        transition: width 0.3s ease;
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

    .ti-input {
        width: 100%;
        min-height: 2.75rem;
        padding: 0.7rem 0.85rem;
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        border: 1.5px solid var(--ti-border);
        /* below 16px iOS zooms the page when the field is focused */
        font-size: 1rem;
        background: var(--ti-bg);
        color: var(--ti-text);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ti-input::placeholder {
        color: var(--ti-muted);
        opacity: 1;
    }

    .ti-card[dir='rtl'] .ti-input {
        text-align: right;
    }

    .ti-input:focus-visible {
        outline: none;
        border-color: var(--_ti-accent-text);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--ti-primary) 25%, transparent);
    }

    .ti-input[aria-invalid='true'] {
        border-color: var(--ti-danger);
    }

    .ti-field-error {
        color: var(--ti-danger);
        font-size: 0.85rem;
        margin-top: 0.35rem;
    }

    .ti-models {
        max-height: 17rem;
        overflow-y: auto;
        border: 1.5px solid var(--ti-border);
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
    }

    .ti-models:empty,
    .ti-empty:empty {
        display: none;
    }

    .ti-search {
        margin-bottom: 0.6rem;
    }

    .ti-brand {
        position: sticky;
        top: 0;
        padding: 0.4rem 0.85rem;
        background: var(--ti-bg);
        color: var(--ti-muted);
        font-size: 0.8rem;
        font-weight: 600;
    }

    .ti-model {
        display: block;
        width: 100%;
        min-height: 2.75rem;
        padding: 0.55rem 0.85rem;
        border: none;
        background: transparent;
        color: var(--ti-text);
        font-size: 0.95rem;
        text-align: start;
        cursor: pointer;
    }

    .ti-model:hover {
        background: var(--ti-surface);
    }

    .ti-model:focus-visible {
        outline-offset: -2px;
    }

    .ti-selected {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        min-height: 2.75rem;
        padding: 0.55rem 0.85rem;
        border: 1.5px solid var(--ti-primary);
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        background: var(--ti-surface);
        overflow-wrap: anywhere;
    }

    .ti-variants {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 8.5rem), 1fr));
        gap: 0.6rem;
    }

    .ti-variants .ti-option {
        margin-bottom: 0;
    }

    .ti-empty {
        color: var(--ti-muted);
        font-size: 0.9rem;
        padding: 0.5rem 0;
    }

    .ti-options {
        margin-top: 1rem;
    }

    .ti-link {
        flex-shrink: 0;
        padding: 0.35rem 0;
        border: none;
        background: none;
        color: inherit;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: underline;
        text-underline-offset: 3px;
        cursor: pointer;
    }

    .ti-edit {
        margin-top: 0.9rem;
        color: var(--ti-muted);
    }

    .ti-skeleton-row {
        height: 2.75rem;
        margin-bottom: 0.6rem;
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        background: var(--ti-border);
        animation: ti-pulse 1.2s ease-in-out infinite alternate;
    }

    @keyframes ti-pulse {
        to {
            opacity: 0.45;
        }
    }

    .ti-option {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        min-height: 2.75rem;
        padding: 0.75rem 0.9rem;
        border-radius: max(0px, calc(var(--ti-radius) - 4px));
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

    .ti-option input {
        margin: 0;
        accent-color: var(--ti-primary);
        width: 1.05rem;
        height: 1.05rem;
        flex-shrink: 0;
    }

    .ti-followups {
        margin-top: 1.1rem;
    }

    .ti-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-top: 1.5rem;
    }

    .ti-btn {
        min-height: 2.75rem;
        padding: 0.7rem 1.2rem;
        border-radius: max(0px, calc(var(--ti-radius) - 4px));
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
        color: var(--ti-on-primary, var(--_ti-on-primary, #fff));
        flex: 1;
    }

    .ti-btn.is-primary:hover:not(:disabled) {
        filter: brightness(0.92);
    }

    .ti-btn.is-secondary {
        background: transparent;
        color: var(--ti-text);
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
        justify-content: space-between;
        gap: 0.75rem;
        color: var(--ti-danger);
        background: color-mix(in srgb, var(--ti-danger) 8%, var(--ti-bg));
        border: 1px solid color-mix(in srgb, var(--ti-danger) 30%, var(--ti-bg));
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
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
        color: var(--_ti-accent-text);
        margin: 0.4rem 0 1rem;
        overflow-wrap: anywhere;
        letter-spacing: -0.02em;
    }

    .ti-result .ti-eyebrow {
        justify-content: center;
    }

    .ti-breakdown {
        margin: 0 0 1.25rem;
        font-size: 0.9rem;
    }

    .ti-breakdown div {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.55rem 0;
        border-top: 1px solid var(--ti-border);
    }

    .ti-breakdown dt {
        color: var(--ti-muted);
    }

    .ti-breakdown dd {
        margin: 0;
        font-weight: 600;
    }

    .ti-spinner {
        width: 1.1rem;
        height: 1.1rem;
        border: 2px solid color-mix(in srgb, currentColor 35%, transparent);
        border-top-color: currentColor;
        border-radius: 50%;
        display: inline-block;
        vertical-align: -2px;
        margin-inline-end: 0.4rem;
        animation: ti-spin 0.7s linear infinite;
    }

    @keyframes ti-spin {
        to {
            transform: rotate(360deg);
        }
    }

    @media (max-width: 480px) {
        .ti-card {
            padding: min(var(--ti-padding), 1.15rem);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation: none !important;
            transition: none !important;
        }
    }
`;class Re extends Error{constructor(e,t,i=null){super(e),this.status=t,this.code=i}}class gt{constructor(e,t){this.apiBase=e.replace(/\/$/,""),this.clientId=t}async request(e,t={}){const i=await fetch(`${this.apiBase}${e}`,{...t,headers:{Accept:"application/json","X-Client-Id":this.clientId,...t.body?{"Content-Type":"application/json"}:{},...t.headers}});if(i.status===429)throw new Re("Too many requests, please try again shortly.",429);const s=await i.json().catch(()=>null);if(!i.ok)throw new Re((s==null?void 0:s.message)??`Request failed (${i.status})`,i.status,(s==null?void 0:s.code)??null);return s==null?void 0:s.data}getProducts(){return this.request("/products")}getVariants(e){return this.request(`/products/${e}/variants`)}getParts(e){return this.request(`/parts?productId=${encodeURIComponent(e)}`)}getQuestionnaire(){return this.request("/questionnaires/trade-in")}calculate(e){return this.request("/calculate",{method:"POST",body:JSON.stringify(e)})}}const f=Object.freeze({DEVICE_SELECT:"DEVICE_SELECT",QUESTIONNAIRE:"QUESTIONNAIRE",PARTS_SELECT:"PARTS_SELECT",CONTACT:"CONTACT",RESULT:"RESULT",NOT_ELIGIBLE:"NOT_ELIGIBLE"});function ce(){return{step:f.DEVICE_SELECT,pending:{catalog:!1,variants:!1,parts:!1,quote:!1},error:null,products:[],variants:[],search:"",selectedProductId:null,selectedVariantId:null,questionnaire:null,questionnaireStepIndex:0,answers:{},needsPartsSelection:!1,parts:[],partsLoaded:!1,partsWithValuesMap:{},repairedPartsBefore:[],customer:{name:"",email:"",phoneNumber:""},touched:{},result:null,decision:null,history:[]}}function Oe(r){return r.parts.filter(e=>String(e.product_id)===String(r.selectedProductId)&&e.type!==null&&e.type!==void 0&&![0,1].includes(Number(e.type)))}function bt(r){var i,s;const e=((s=(i=r.questionnaire)==null?void 0:i.steps)==null?void 0:s.length)??0,t=e+2;switch(r.step){case f.DEVICE_SELECT:return 0;case f.QUESTIONNAIRE:return(1+r.questionnaireStepIndex)/t;case f.PARTS_SELECT:return(.5+r.questionnaireStepIndex)/t;case f.CONTACT:return(1+e)/t;default:return 1}}function W(r,e){return e.productId!==void 0&&String(e.productId)!==String(r.selectedProductId)}function yt(r){var e,t;return((t=(e=r.questionnaire)==null?void 0:e.steps)==null?void 0:t[r.questionnaireStepIndex])??null}function Q(r){return[...r.history,{step:r.step,questionnaireStepIndex:r.questionnaireStepIndex}]}function qe(r,e){var t,i,s,n;switch(e.type){case"PENDING":return W(r,e)?r:{...r,pending:{...r.pending,[e.scope]:e.value},error:e.value&&((t=r.error)==null?void 0:t.scope)===e.scope?null:r.error};case"ERROR":return W(r,e)?r:{...r,error:{scope:e.scope,key:e.key}};case"PRODUCTS_LOADED":return{...r,products:e.products};case"QUESTIONNAIRE_LOADED":return{...r,questionnaire:e.questionnaire};case"PARTS_LOADED":return W(r,e)?r:{...r,parts:e.parts,partsLoaded:!0};case"SEARCH":return{...r,search:e.value};case"SELECT_PRODUCT":return{...r,selectedProductId:e.productId,selectedVariantId:null,variants:[],parts:[],partsLoaded:!1,repairedPartsBefore:[],pending:{...r.pending,variants:!1,parts:!1},error:null};case"VARIANTS_LOADED":{if(W(r,e))return r;const o=e.variants.length===1?e.variants[0].id:r.selectedVariantId;return{...r,variants:e.variants,selectedVariantId:o}}case"SELECT_VARIANT":return{...r,selectedVariantId:e.variantId};case"GO_TO_QUESTIONNAIRE":return{...r,history:Q(r),step:f.QUESTIONNAIRE,questionnaireStepIndex:0};case"SET_ANSWER":return{...r,answers:{...r.answers,[e.key]:{value:e.value,checkboxes:[]}},...e.key==="repair_history"&&e.value!=="local"?{repairedPartsBefore:[],needsPartsSelection:!1}:{}};case"TOGGLE_CHECKBOX":{const o=r.answers[e.key]??{value:null,checkboxes:[]},a=e.checked?[...o.checkboxes,e.value]:o.checkboxes.filter(l=>l!==e.value);return{...r,answers:{...r.answers,[e.key]:{...o,checkboxes:a}}}}case"QUESTIONNAIRE_NEXT":{const o=yt(r),a=r.answers[o.key];if(!a)return r;const l=o.options.find(m=>m.value===a.value),c=r.questionnaire.steps,h=r.questionnaireStepIndex>=c.length-1,d=Q(r);return(i=l==null?void 0:l.conditional_checkboxes)!=null&&i.length&&a.checkboxes.length===0?r:l!=null&&l.skip_to_contact?{...r,history:d,step:f.CONTACT}:l!=null&&l.hard_stop?{...r,history:d,step:f.NOT_ELIGIBLE}:l!=null&&l.triggers_parts_selection?{...r,history:d,needsPartsSelection:!0,step:f.PARTS_SELECT,questionnaireStepIndex:h?c.length:r.questionnaireStepIndex+1}:h?{...r,history:d,step:f.CONTACT}:{...r,history:d,questionnaireStepIndex:r.questionnaireStepIndex+1}}case"PARTS_DONE":{const o=r.partsLoaded&&Oe(r).length===0;if(r.needsPartsSelection&&r.repairedPartsBefore.length===0&&!o)return r;const a=((s=r.questionnaire)==null?void 0:s.steps)??[],l=r.questionnaireStepIndex,c=Q(r);return l>=a.length?{...r,history:c,step:f.CONTACT}:{...r,history:c,step:f.QUESTIONNAIRE,questionnaireStepIndex:l}}case"SET_PART_VALUE":return{...r,partsWithValuesMap:{...r.partsWithValuesMap,[e.partId]:e.value}};case"SET_REPAIRED_PARTS_BEFORE":return{...r,repairedPartsBefore:e.partIds};case"BACK":{if(r.history.length===0)return r;const o=r.history[r.history.length-1];return{...r,step:o.step,questionnaireStepIndex:o.questionnaireStepIndex,history:r.history.slice(0,-1)}}case"UPDATE_CUSTOMER":return{...r,customer:{...r.customer,...e.customer}};case"TOUCH":return{...r,touched:{...r.touched,...Object.fromEntries(e.fields.map(o=>[o,!0]))}};case"RESULT_LOADED":return{...r,history:Q(r),step:f.RESULT,result:e.result,decision:null};case"DECIDE":return{...r,decision:e.decision};case"RESTART":return{...ce(),products:r.products,questionnaire:r.questionnaire,customer:r.customer,pending:{...ce().pending,catalog:r.pending.catalog},error:((n=r.error)==null?void 0:n.scope)==="catalog"?r.error:null};default:return r}}const vt={"90+":98,"85-89":86,"80-84":81,below80:79};function $(r,e){var t;return(t=r.answers[e])==null?void 0:t.value}function Y(r,e){var t;return((t=r.answers[e])==null?void 0:t.checkboxes)??[]}function _t(r,e){const t=$(e,"power"),i=$(e,"repair_history"),s=$(e,"battery_health"),n=$(e,"screen_body"),o=$(e,"cosmetics"),a=$(e,"hardware"),l=$(e,"cameras"),c=$(e,"connectivity"),h=$(e,"biometrics"),d=Y(e,"screen_body"),m=Y(e,"hardware"),g=Y(e,"cameras"),b=Y(e,"connectivity"),I=o==="none"||!o?3:o==="light"?2:1;switch(r.type===null||r.type===void 0?null:Number(r.type)){case 0:return t==="yes"?1:0;case 1:return i==="local"?1:0;case 2:return vt[s]??98;case 3:return n==="no"&&d.includes("Front Screen")?0:I;case 4:return n==="no"&&d.includes("Back Glass")?0:I;case 5:return a==="no"&&m.includes("Charging Port")?0:1;case 6:return a==="no"&&m.includes("Volume Buttons")?0:1;case 7:return a==="no"&&m.includes("Earpiece")?0:1;case 8:return a==="no"&&m.includes("Loudspeaker")?0:1;case 12:return l==="no"&&g.includes("Back Camera")?0:1;case 13:return l==="no"&&g.includes("Front Camera")?0:1;case 15:return a==="no"&&m.includes("Power Button")?0:1;case 17:return a==="no"&&m.includes("Vibration Motor")?0:1;case 20:case 21:return h==="yes"?1:0;case 23:return c==="no"&&b.includes("NFC")?0:1;case 24:return c==="no"&&b.includes("WiFi")?0:1;case 25:return c==="no"&&b.includes("Bluetooth")?0:1;default:return 1}}function De(r){const e={},t=new Set(r.repairedPartsBefore.map(Number)),i=new Set([0,1,2]);for(const s of r.parts){const n=s.type===null||s.type===void 0?null:Number(s.type);if(n===null)continue;const o=Number(s.id),a=t.has(o)?0:_t(s,r);e[String(s.id)]=a,n!==null&&!i.has(n)&&a===0&&t.add(o)}if(t.size>0){const s=r.parts.find(n=>Number(n.type)===1);s&&(e[String(s.id)]=1)}return{variantId:Number(r.selectedVariantId),customer:{name:r.customer.name.trim(),email:r.customer.email.trim(),phoneNumber:r.customer.phoneNumber.trim()},repairedPartsBefore:[...t],partsWithValuesMap:e}}const $t=/^[^\s@]+@[^\s@]+\.[^\s@]+$/,St=/^(010|011|012|015)\d{8}$/,de=["name","email","phoneNumber"];function Ue(r){if(!r)return null;try{return new RegExp(`^(?:${r})$`)}catch{return console.warn("[trade-in-calculator] Ignored an invalid phone-pattern:",r),null}}function Le(r,e=null){const t=String(r??"").replace(/[٠-٩]/g,i=>i.charCodeAt(0)-1632).replace(/[۰-۹]/g,i=>i.charCodeAt(0)-1776).replace(/[\s\-().\u200e\u200f\u202a-\u202e\u2066-\u2069]/g,"");return e?t:t.replace(/^(?:\+|00)20(?=1[0125]\d{8}$)/,"0")}function Be(r,e=null){var i,s;const t={name:!!((i=r.name)!=null&&i.trim()),email:$t.test(((s=r.email)==null?void 0:s.trim())??""),phoneNumber:(e??St).test(Le(r.phoneNumber,e))};return de.filter(n=>!t[n])}const He={fromAttribute(r){if(!r)return null;try{return JSON.parse(r)}catch{return console.warn("[trade-in-calculator] Ignored an attribute that is not valid JSON:",r),null}}};function Me(r,e){return JSON.stringify(r)!==JSON.stringify(e)}const Et={primaryColor:"--ti-primary",backgroundColor:"--ti-bg",textColor:"--ti-text",radius:"--ti-radius",maxWidth:"--ti-max-width",fontFamily:"font-family"};function wt(r,e){const t=String(e??"").split(",").map(i=>i.trim().toLowerCase()).filter(Boolean);return r.filter(i=>{var s;return!t.includes(String(((s=i.brand)==null?void 0:s.name)??"").trim().toLowerCase())})}function At(r,e){const t=String(e??"").toLowerCase().split(/\s+/).filter(Boolean);return t.length?r.filter(i=>{var n;const s=`${((n=i.brand)==null?void 0:n.name)??""} ${i.name}`.toLowerCase();return t.every(o=>s.includes(o))}):r}function xt(r,e){let t;const i={minimumFractionDigits:0,maximumFractionDigits:2};try{t=new Intl.NumberFormat(r,i)}catch{t=new Intl.NumberFormat("en",i)}return s=>`${t.format(Number(s))} ${e}`.trim()}function Ct(r){const[e,t,i]=r.map(n=>{const o=n/255;return o<=.04045?o/12.92:((o+.055)/1.055)**2.4}),s=.2126*e+.7152*t+.0722*i;return 1.05/(s+.05)>=(s+.05)/.05?"#ffffff":"#111111"}const ue=new Map;function Tt(r){var e;if(!r||!((e=globalThis.CSS)!=null&&e.supports("color",r)))return null;if(!ue.has(r)){const t=document.createElement("canvas");t.width=t.height=1;const i=t.getContext("2d",{willReadFrequently:!0});if(!i)return null;i.fillStyle=r,i.fillRect(0,0,1,1),ue.set(r,[...i.getImageData(0,0,1,1).data].slice(0,3))}return ue.get(r)}function pe({state:r,t:e,retry:t},i){const{error:s}=r;return!s||!i.includes(s.scope)?u:p`
        <div class="ti-error" part="error" role="alert">
            <span>${e(s.key)}</span>
            ${s.scope==="quote"?u:p`<button type="button" class="ti-link" @click=${()=>t(s.scope)}>${e("try-again")}</button>`}
        </div>
    `}function P(r,e,t,i=u){return p`
        ${r?p`<p class="ti-eyebrow" part="eyebrow"><span>${r}</span>${i}</p>`:u}
        <h2 class="ti-title" part="title" tabindex="-1">${e}</h2>
        ${t?p`<p class="ti-subtitle" part="subtitle">${t}</p>`:u}
    `}function K({state:r,dispatch:e,t}){return p`
        <button
            type="button"
            class="ti-btn is-ghost"
            part="button button-back"
            ?disabled=${r.pending.quote}
            @click=${()=>e({type:"BACK"})}
        >
            <span class="ti-arrow" aria-hidden="true">←</span> ${t("back")}
        </button>
    `}function J(r,{disabled:e=!1,busy:t=!1}={}){return p`
        <button type="submit" class="ti-btn is-primary" part="button button-primary" ?disabled=${e||t}>
            ${t?p`<span class="ti-spinner" aria-hidden="true"></span>`:u}${r}
        </button>
    `}function X(r,e){return p`
        <form
            class="ti-step"
            novalidate
            @submit=${t=>{t.preventDefault(),r()}}
        >
            ${e}
        </form>
    `}function he({t:r},e){return p`
        <div role="status" class="ti-skeleton">
            <span class="ti-sr-only">${r("loading")}</span>
            ${Array.from({length:e},()=>p`<div class="ti-skeleton-row"></div>`)}
        </div>
    `}function Z({type:r,name:e,label:t,checked:i,onChange:s,onPointerDown:n}){return p`
        <label
            class="ti-option ${i?"is-active":""}"
            part="option ${i?"option-selected":""}"
            @pointerdown=${n??u}
        >
            <input type=${r} name=${e} .checked=${i} @change=${o=>s(o.target.checked)} />
            <span>${t}</span>
        </label>
    `}const kt=6;function Pt(r){var e;return(e=r.brand)!=null&&e.name?`${r.brand.name} ${r.name}`:r.name}function It(r){var t;const e=new Map;for(const i of r){const s=((t=i.brand)==null?void 0:t.name)??"";e.set(s,[...e.get(s)??[],i])}return[...e]}function Nt(r){const{state:e,dispatch:t,t:i,products:s}=r,n=At(s,e.search),o=a=>t({type:"SELECT_PRODUCT",productId:a.id});return e.pending.catalog?he(r,4):s.length?p`
        ${s.length>kt?p`
                  <input
                      class="ti-input ti-search"
                      part="input search"
                      type="search"
                      autocomplete="off"
                      placeholder=${i("search-model")}
                      aria-label=${i("search-model")}
                      .value=${e.search}
                      @input=${a=>t({type:"SEARCH",value:a.target.value})}
                      @keydown=${a=>{a.key!=="Enter"||a.isComposing||(a.preventDefault(),n.length===1&&o(n[0]))}}
                  />
              `:u}
        <p class="ti-empty" role="status">${n.length?u:i("no-models")}</p>
        <div class="ti-models" part="model-list">
            ${It(n).map(([a,l])=>p`
                    <div role="group" aria-label=${a||u}>
                        ${a?p`<p class="ti-brand" aria-hidden="true">${a}</p>`:u}
                        ${l.map(c=>p`
                                <button type="button" class="ti-model" part="model" @click=${()=>o(c)}>
                                    ${c.name}
                                </button>
                            `)}
                    </div>
                `)}
        </div>
    `:e.error?u:p`<p class="ti-empty">${i("no-devices")}</p>`}function Rt(r){const{state:e,dispatch:t,t:i}=r;return e.pending.variants?he(r,1):e.variants.length?p`
        <div class="ti-variants" role="radiogroup" aria-labelledby="ti-variant-label">
            ${e.variants.map(s=>Z({type:"radio",name:"variant",label:s.name,checked:String(s.id)===String(e.selectedVariantId),onChange:()=>t({type:"SELECT_VARIANT",variantId:s.id})}))}
        </div>
    `:e.error?u:p`<p class="ti-empty">${i("no-variants")}</p>`}function Ot(r){const{state:e,dispatch:t,t:i,products:s}=r,n=s.find(o=>String(o.id)===String(e.selectedProductId));return X(()=>t({type:"GO_TO_QUESTIONNAIRE"}),p`
            ${P(i("trade-in"),i("select-device"),i("choose-device"))}
            ${pe(r,["catalog","variants"])}

            <div class="ti-field">
                <p class="ti-label">${i("model")}</p>
                ${n?p`
                          <div class="ti-selected" part="selected-model">
                              <strong>${Pt(n)}</strong>
                              <button
                                  type="button"
                                  class="ti-link"
                                  @click=${()=>t({type:"SELECT_PRODUCT",productId:null})}
                              >
                                  ${i("change")}
                              </button>
                          </div>
                      `:Nt(r)}
            </div>

            ${n?p`
                      <div class="ti-field">
                          <p class="ti-label" id="ti-variant-label">${i("variant")}</p>
                          ${Rt(r)}
                      </div>
                  `:u}

            <div class="ti-actions" part="actions">
                ${J(i("continue"),{disabled:!n||!e.selectedVariantId||!e.questionnaire})}
            </div>
        `)}function qt(r){var b,I;const{state:e,dispatch:t,t:i,translateStep:s,autoAdvance:n}=r,o=((b=e.questionnaire)==null?void 0:b.steps)??[],a=o[e.questionnaireStepIndex];if(!a)return p`<p>${i("loading-questionnaire")}</p>`;const{title:l,question:c,options:h}=s(a),d=e.answers[a.key],m=((I=h.find(v=>v.value===(d==null?void 0:d.value)))==null?void 0:I.conditional_checkboxes)??[],g=!!(d&&(!m.length||d.checkboxes.length>0));return X(()=>t({type:"QUESTIONNAIRE_NEXT"}),p`
            ${P(l,c,null,p`<span>${i("step")} ${e.questionnaireStepIndex+1} ${i("of")} ${o.length}</span>`)}

            <div class="ti-options" role="radiogroup" aria-label=${c}>
                ${h.map(v=>Z({type:"radio",name:a.key,label:v.label,checked:(d==null?void 0:d.value)===v.value,onPointerDown:n.pointerDown,onChange:()=>{var te;t({type:"SET_ANSWER",key:a.key,value:v.value}),(te=v.conditional_checkboxes)!=null&&te.length||n.answered()}}))}
            </div>

            ${m.length?p`
                      <div class="ti-followups" role="group" aria-labelledby="ti-followups-label">
                          <p class="ti-label" id="ti-followups-label">${i("select-issues")}</p>
                          ${m.map(v=>Z({type:"checkbox",name:`${a.key}-issues`,label:v.label,checked:d.checkboxes.includes(v.value),onChange:te=>t({type:"TOGGLE_CHECKBOX",key:a.key,value:v.value,checked:te})}))}
                      </div>
                  `:u}

            <div class="ti-actions" part="actions">
                ${K(r)} ${J(i("next"),{disabled:!g})}
            </div>
        `)}function Dt(r){const{state:e,dispatch:t,t:i}=r,s=Oe(e),n=l=>e.repairedPartsBefore.some(c=>String(c)===String(l.id)),o=e.partsLoaded&&s.length===0;function a(l,c){const h=e.repairedPartsBefore.filter(d=>String(d)!==String(l.id));t({type:"SET_REPAIRED_PARTS_BEFORE",partIds:c?[...h,l.id]:h})}return X(()=>t({type:"PARTS_DONE"}),p`
            ${P(i("repair-details"),i("repaired-parts"),i("repair-subtitle"))}
            ${pe(r,["parts"])}
            ${e.pending.parts?he(r,3):u}
            ${o?p`<p class="ti-empty">${i("no-parts")}</p>`:u}

            <div class="ti-options" role="group" aria-label=${i("repaired-parts")}>
                ${s.map(l=>Z({type:"checkbox",name:"repaired-parts",label:l.name,checked:n(l),onChange:c=>a(l,c)}))}
            </div>

            <div class="ti-actions" part="actions">
                ${K(r)}
                ${J(i("continue"),{disabled:!o&&e.repairedPartsBefore.length===0})}
            </div>
        `)}const Ut=[{field:"name",id:"ti-name",label:"full-name",error:"error-name",type:"text",autocomplete:"name"},{field:"email",id:"ti-email",label:"email",error:"error-email",type:"email",autocomplete:"email"},{field:"phoneNumber",id:"ti-phone",label:"phone-number",error:"error-phone",type:"tel",autocomplete:"tel"}];function Lt(r){const{state:e,dispatch:t,t:i,submit:s,phonePattern:n}=r,o=Be(e.customer,n),a=e.pending.quote;return X(s,p`
            ${P(i("almost-done"),i("details"),i("contact-subtitle"))}
            ${pe(r,["parts","quote"])}
            ${Ut.map(({field:l,id:c,label:h,error:d,type:m,autocomplete:g})=>{const b=e.touched[l]&&o.includes(l);return p`
                    <div class="ti-field">
                        <label class="ti-label" part="label" for=${c}>${i(h)}</label>
                        <input
                            id=${c}
                            class="ti-input"
                            part="input"
                            type=${m}
                            name=${g}
                            autocomplete=${g}
                            dir=${l==="name"?"auto":"ltr"}
                            required
                            ?readonly=${a}
                            aria-invalid=${b?"true":"false"}
                            aria-describedby=${b?`${c}-error`:u}
                            .value=${e.customer[l]??""}
                            @input=${I=>t({type:"UPDATE_CUSTOMER",customer:{[l]:I.target.value}})}
                            @change=${()=>t({type:"TOUCH",fields:[l]})}
                        />
                        ${b?p`<p class="ti-field-error" part="field-error" id="${c}-error">${i(d)}</p>`:u}
                    </div>
                `})}

            <slot name="contact-note"></slot>

            <div class="ti-actions" part="actions">
                ${K(r)} ${J(i(a?"calculating":"get-quote"),{busy:a})}
            </div>
        `)}function F(r,e,t){return p`
        <button type="button" class="ti-btn is-${e}" part="button button-${e}" @click=${t}>${r}</button>
    `}function Bt({state:r,t:e,money:t,hideBreakdown:i}){const{variantPrice:s,partsTotal:n}=r.result;return i||s==null||n==null?u:p`
        <dl class="ti-breakdown" part="breakdown">
            <div><dt>${e("device-value")}</dt><dd><bdi>${t(s)}</bdi></dd></div>
            <div><dt>${e("parts-adjustment")}</dt><dd><bdi>${t(n)}</bdi></dd></div>
        </dl>
    `}function Ht(r){const{state:e,dispatch:t,t:i,money:s}=r,n=e.decision==="accepted";return p`
        <div class="ti-step ti-result">
            <slot name=${n?"accepted":"declined"}>
                ${P(null,i(n?"accepted-title":"declined-title"),i(n?"accepted-subtitle":"declined-subtitle",{price:s(e.result.finalPrice)}))}
            </slot>
            <div class="ti-actions" part="actions">
                ${n?u:F(i("view-offer"),"primary",()=>t({type:"DECIDE",decision:null}))}
                ${F(i("start-over"),"secondary",()=>t({type:"RESTART"}))}
            </div>
        </div>
    `}function Mt(r){const{state:e,dispatch:t,t:i,money:s,decide:n}=r;return e.decision?Ht(r):p`
        <div class="ti-step ti-result">
            ${P(i("offer"),i("valuation"))}
            <div class="ti-result-value" part="price"><bdi>${s(e.result.finalPrice)}</bdi></div>
            ${Bt(r)}
            <slot name="offer-note"></slot>
            <div class="ti-actions" part="actions">
                ${F(i("decline"),"secondary",()=>n("rejected"))}
                ${F(i("accept-offer"),"primary",()=>n("accepted"))}
            </div>
            <button type="button" class="ti-link ti-edit" @click=${()=>t({type:"BACK"})}>
                ${i("edit-answers")}
            </button>
        </div>
    `}function Vt(r){const{dispatch:e,t}=r;return p`
        <div class="ti-step ti-result">
            <slot name="not-eligible">
                ${P(t("result"),t("not-eligible"),t("not-eligible-subtitle"))}
            </slot>
            <div class="ti-actions" part="actions">
                ${K(r)} ${F(t("start-over"),"primary",()=>e({type:"RESTART"}))}
            </div>
        </div>
    `}const me={en:{"trade-in":"Trade-in valuation","select-device":"Select your device","choose-device":"Choose your model and storage to get started.",model:"Model","choose-model":"Choose a model",variant:"Storage / Variant","choose-variant":"Choose a variant",continue:"Continue",back:"Back",next:"Next",step:"Step",of:"of","almost-done":"Almost done",details:"Your details","contact-subtitle":"We'll use these to send your trade-in quote.","full-name":"Full name",email:"Email","phone-number":"Phone number",calculating:"Calculating...","get-quote":"Get my quote",offer:"Your offer",valuation:"Trade-in valuation",decline:"Decline","accept-offer":"Accept offer",result:"Result","not-eligible":"We're unable to provide a quote","not-eligible-subtitle":"Based on your answers, this device isn't eligible for trade-in right now.","start-over":"Start over","repair-details":"3rd-party repair details","repaired-parts":"Repaired parts","repair-subtitle":"You told us this device was repaired locally / by a 3rd party. Tell us which parts were replaced.","no-parts":"No parts found for this device.","replaced-part":"Replaced by a local / 3rd-party shop","device-value":"Device value","parts-adjustment":"Parts adjustment",currency:"EGP","loading-questionnaire":"Loading questionnaire...","generic-error":"Something went wrong.","error-missing-client":"This calculator is not configured correctly. The embed client ID is missing.","error-invalid-client":"This embed client ID is invalid or expired. Please ask the website owner to generate a new key from the vendor dashboard.","error-suspended-client":"This trade-in calculator is temporarily unavailable because the vendor account is suspended.","error-origin":"This calculator is not authorized to run on this website. Please contact the website owner.","error-rate-limit":"Too many requests were sent. Please wait a moment and try again.","search-model":"Search for your model","no-models":"No models match your search.","no-devices":"No devices are available for trade-in right now.","no-variants":"No options are available for this model.",change:"Change",loading:"Loading...","try-again":"Try again",progress:"Progress","select-issues":"Select everything that applies","error-name":"Enter your full name.","error-email":"Enter a valid email address, like name@example.com.","error-phone":"Enter a valid mobile number, like 01012345678.","error-quote":"We couldn't price this device. Check your details and try again.","edit-answers":"Edit my answers","accepted-title":"Offer accepted","accepted-subtitle":"You accepted an offer of {price}.","declined-title":"Offer declined","declined-subtitle":"Changed your mind? You can go back to your offer.","view-offer":"Back to my offer",questions:{power:{title:"Power & Functionality",question:"Is your device functional and able to turn on?",options:{yes:"Yes, it works perfectly",no:"No, it won't turn on"}},repair_history:{title:"Repair History",question:"Has your device been repaired before?",options:{never:"Never repaired",authorized:"Authorised Service",local:"Local / 3rd Party"}},battery_health:{title:"Battery Health",question:"What is the maximum capacity of your battery?",options:{"90+":"90% or higher","85-89":"85% - 89%","80-84":"80% - 84%",below80:"Below 80% / Service"}},screen_body:{title:"Screen & Body",question:"Is the screen and back glass completely intact with NO cracks?",options:{yes:"Yes, perfect condition",no:"No, there are cracks"},checkboxes:{"Front Screen":"Front Screen","Back Glass":"Back Glass"}},cosmetics:{title:"Cosmetics",question:"Are there any scratches on the body or screen?",options:{none:"No scratches (Mint)",light:"Light scratches",visible:"Visible / Deep"}},hardware:{title:"Hardware Check",question:"Do all buttons, speakers, and ports work properly?",options:{yes:"Yes, all working",no:"No, some issues"},checkboxes:{"Charging Port":"Charging Port","Volume Buttons":"Volume Buttons","Power Button":"Power Button",Earpiece:"Earpiece",Loudspeaker:"Loudspeaker","Vibration Motor":"Vibration Motor"}},cameras:{title:"Cameras",question:"Test your cameras. Do they work without spots or shaking?",options:{yes:"Yes, crystal clear",no:"No, I see issues"},checkboxes:{"Front Camera":"Front Camera","Back Camera":"Back Camera"}},connectivity:{title:"Connectivity",question:"Do Wi-Fi, Bluetooth, GPS, and NFC work?",options:{yes:"Yes, all connect",no:"No, connectivity issues"},checkboxes:{Network:"Network",WiFi:"Wi-Fi",Bluetooth:"Bluetooth",NFC:"NFC",GPS:"GPS"}},biometrics:{title:"Biometrics",question:"Does Face ID or Fingerprint sensor work properly?",options:{yes:"Yes, works fine",no:"No, not working"}}}},ar:{"trade-in":"تقييم الجهاز","select-device":"اختر جهازك","choose-device":"اختر موديل الجهاز والسعة للبدء.",model:"الموديل","choose-model":"اختر الموديل",variant:"السعة / الإصدار","choose-variant":"اختر الإصدار",continue:"متابعة",back:"رجوع",next:"التالي",step:"الخطوة",of:"من","almost-done":"أوشكت على الانتهاء",details:"بياناتك","contact-subtitle":"سنستخدم هذه البيانات لإرسال عرض الاستبدال الخاص بك.","full-name":"الاسم الكامل",email:"البريد الإلكتروني","phone-number":"رقم الهاتف",calculating:"جاري الحساب...","get-quote":"احصل على عرض السعر",offer:"عرضك",valuation:"تقييم الجهاز",decline:"رفض","accept-offer":"قبول العرض",result:"النتيجة","not-eligible":"لا يمكننا تقديم عرض سعر","not-eligible-subtitle":"بناءً على إجاباتك، هذا الجهاز غير مؤهل للاستبدال حالياً.","start-over":"البدء من جديد","repair-details":"تفاصيل الإصلاح الخارجي","repaired-parts":"الأجزاء التي تم إصلاحها","repair-subtitle":"ذكرت أن الجهاز تم إصلاحه محلياً أو لدى طرف ثالث. حدد الأجزاء التي تم استبدالها.","no-parts":"لا توجد أجزاء لهذا الجهاز.","replaced-part":"تم استبداله لدى محل إصلاح محلي أو طرف ثالث","device-value":"قيمة الجهاز","parts-adjustment":"تعديل الأجزاء",currency:"جنيه","loading-questionnaire":"جاري تحميل الأسئلة...","generic-error":"حدث خطأ ما.","error-missing-client":"لم يتم إعداد حاسبة الاستبدال بشكل صحيح. مفتاح العميل غير موجود.","error-invalid-client":"مفتاح العميل غير صحيح أو منتهي الصلاحية. يرجى مطالبة مسؤول الموقع بإنشاء مفتاح جديد من لوحة تحكم البائع.","error-suspended-client":"حاسبة الاستبدال غير متاحة مؤقتاً لأن حساب البائع موقوف.","error-origin":"هذه الحاسبة غير مصرح لها بالعمل على هذا الموقع. يرجى التواصل مع مسؤول الموقع.","error-rate-limit":"تم إرسال طلبات كثيرة. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.","search-model":"ابحث عن موديل جهازك","no-models":"لا توجد موديلات مطابقة لبحثك.","no-devices":"لا توجد أجهزة متاحة للاستبدال حالياً.","no-variants":"لا توجد خيارات متاحة لهذا الموديل.",change:"تغيير",loading:"جاري التحميل...","try-again":"حاول مرة أخرى",progress:"التقدم","select-issues":"حدد كل ما ينطبق","error-name":"أدخل اسمك الكامل.","error-email":"أدخل بريداً إلكترونياً صحيحاً، مثل name@example.com.","error-phone":"أدخل رقم موبايل صحيحاً، مثل 01012345678.","error-quote":"تعذر تسعير هذا الجهاز. راجع بياناتك وحاول مرة أخرى.","edit-answers":"تعديل إجاباتي","accepted-title":"تم قبول العرض","accepted-subtitle":"لقد قبلت عرضاً بقيمة {price}.","declined-title":"تم رفض العرض","declined-subtitle":"غيرت رأيك؟ يمكنك العودة إلى عرضك.","view-offer":"العودة إلى عرضي",questions:{power:{title:"الطاقة والوظائف",question:"هل الجهاز يعمل ويمكن تشغيله؟",options:{yes:"نعم، يعمل بشكل مثالي",no:"لا، لا يعمل"}},repair_history:{title:"سجل الإصلاح",question:"هل تم إصلاح الجهاز من قبل؟",options:{never:"لم يتم إصلاحه",authorized:"مركز خدمة معتمد",local:"إصلاح محلي / طرف ثالث"}},battery_health:{title:"صحة البطارية",question:"ما السعة القصوى لبطارية الجهاز؟",options:{"90+":"90% أو أكثر","85-89":"85% - 89%","80-84":"80% - 84%",below80:"أقل من 80% / تحتاج إلى خدمة"}},screen_body:{title:"الشاشة والهيكل",question:"هل الشاشة والزجاج الخلفي سليمان تماماً وبدون كسور؟",options:{yes:"نعم، بحالة ممتازة",no:"لا، توجد كسور"},checkboxes:{"Front Screen":"الشاشة الأمامية","Back Glass":"الزجاج الخلفي"}},cosmetics:{title:"المظهر الخارجي",question:"هل توجد خدوش على الهيكل أو الشاشة؟",options:{none:"لا توجد خدوش (كالجديد)",light:"خدوش خفيفة",visible:"خدوش واضحة / عميقة"}},hardware:{title:"فحص الأجهزة",question:"هل تعمل الأزرار والسماعات والمنافذ بشكل صحيح؟",options:{yes:"نعم، كلها تعمل",no:"لا، توجد بعض المشاكل"},checkboxes:{"Charging Port":"منفذ الشحن","Volume Buttons":"أزرار الصوت","Power Button":"زر التشغيل",Earpiece:"سماعة المكالمات",Loudspeaker:"السماعة الخارجية","Vibration Motor":"محرك الاهتزاز"}},cameras:{title:"الكاميرات",question:"اختبر الكاميرات. هل تعمل بدون بقع أو اهتزاز؟",options:{yes:"نعم، الصورة واضحة",no:"لا، توجد مشاكل"},checkboxes:{"Front Camera":"الكاميرا الأمامية","Back Camera":"الكاميرا الخلفية"}},connectivity:{title:"الاتصال",question:"هل تعمل شبكة الهاتف والواي فاي والبلوتوث وGPS وNFC؟",options:{yes:"نعم، كلها تعمل",no:"لا، توجد مشاكل في الاتصال"},checkboxes:{Network:"الشبكة",WiFi:"الواي فاي",Bluetooth:"البلوتوث",NFC:"NFC",GPS:"GPS"}},biometrics:{title:"المقاييس الحيوية",question:"هل تعمل بصمة الوجه أو بصمة الإصبع بشكل صحيح؟",options:{yes:"نعم، تعمل جيداً",no:"لا، لا تعمل"}}}}};function z(r){return String(r||"en").toLowerCase().startsWith("ar")?"ar":"en"}function Ve(r,e){return!r||typeof r!="object"?{}:r.en||r.ar?r[z(e)]??{}:r}function Ft(r,e){const t=me[z(r)],i=Ve(e,r);return(s,n={})=>Object.entries(n).reduce((o,[a,l])=>o.replaceAll(`{${a}}`,()=>l),String(i[s]??t[s]??me.en[s]??s))}function zt(r,e,t){var n;const i=me[z(e)].questions[r.key],s=(n=Ve(t,e).questions)==null?void 0:n[r.key];return!i&&!s?r:{...r,title:(s==null?void 0:s.title)??(i==null?void 0:i.title)??r.title,question:(s==null?void 0:s.question)??(i==null?void 0:i.question)??r.question,options:r.options.map(o=>{var a,l,c;return{...o,label:((a=s==null?void 0:s.options)==null?void 0:a[o.value])??((l=i==null?void 0:i.options)==null?void 0:l[o.value])??o.label,conditional_checkboxes:(c=o.conditional_checkboxes)==null?void 0:c.map(h=>{var d,m;return{...h,label:((d=s==null?void 0:s.checkboxes)==null?void 0:d[h.value])??((m=i==null?void 0:i.checkboxes)==null?void 0:m[h.value])??h.label}})}})}}function jt(r){return z(r)==="ar"}const Gt=250,Wt={[f.DEVICE_SELECT]:Ot,[f.QUESTIONNAIRE]:qt,[f.PARTS_SELECT]:Dt,[f.CONTACT]:Lt,[f.RESULT]:Mt,[f.NOT_ELIGIBLE]:Vt},Qt={missing_client_id:"error-missing-client",invalid_client_id:"error-invalid-client",suspended_vendor:"error-suspended-client",origin_not_allowed:"error-origin"};function Yt(r){return(r==null?void 0:r.status)===429?"error-rate-limit":(r==null?void 0:r.status)===422?"error-quote":Qt[r==null?void 0:r.code]??"generic-error"}function fe(r){return[r.step,r.step===f.QUESTIONNAIRE?r.questionnaireStepIndex:"",r.decision??""].join(":")}class ee extends V{constructor(){super();A(this,"dispatch",t=>{const i=this._state;this._state=qe(i,t),this.requestUpdate(),t.type==="SELECT_PRODUCT"&&t.productId!=null&&this._loadVariants(),t.type==="GO_TO_QUESTIONNAIRE"&&!this._state.partsLoaded&&this._loadParts(),t.type==="RESTART"&&(this._run++,this._state.pending.catalog?this._loadCatalog():this._applyPreselection()),this._announceStep(i)});A(this,"_retry",t=>{t==="catalog"&&this._loadCatalog(),t==="variants"&&this._loadVariants(),t==="parts"&&this._loadParts()});A(this,"_submit",async()=>{var o;if(this._state.pending.quote)return;const t=Ue(this.phonePattern);if(Be(this._state.customer,t).length){this.dispatch({type:"TOUCH",fields:de}),await this.updateComplete,(o=this.renderRoot.querySelector('[aria-invalid="true"]'))==null||o.focus();return}this.dispatch({type:"UPDATE_CUSTOMER",customer:{phoneNumber:Le(this._state.customer.phoneNumber,t)}});const s=this._run;await this._request("quote",async()=>{if(!this._state.partsLoaded){const{selectedProductId:a}=this._state,l=await this._api.getParts(a);if(s!==this._run)return[];this.dispatch({type:"PARTS_LOADED",productId:a,parts:l})}return[{type:"RESULT_LOADED",result:await this._api.calculate(De(this._state))}]})&&this._emit("trade-in:quote",{result:this._state.result})});A(this,"_decide",t=>{const{result:i}=this._state,s=t==="accepted"?{result:i,payload:De(this._state)}:{result:i};this._emit(`trade-in:${t}`,s,!0)&&this.dispatch({type:"DECIDE",decision:t})});A(this,"_advance",{pointerDown:()=>{this._pointerUsed=!0},answered:()=>{const t=this._pointerUsed;this._pointerUsed=!1,clearTimeout(this._advanceTimer),!(!this.autoAdvance||!t)&&(this._advanceTimer=setTimeout(()=>this.dispatch({type:"QUESTIONNAIRE_NEXT"}),Gt))}});this.apiBase="",this.clientId="",this.excludeBrands="oppo",this._state=ce(),this._run=0,this._pointerUsed=!1}connectedCallback(){super.connectedCallback(),this.fontFamily||this._ensureFontLoaded()}disconnectedCallback(){super.disconnectedCallback(),clearTimeout(this._advanceTimer)}restart(){this.dispatch({type:"RESTART"})}_ensureFontLoaded(){const t="trade-in-widget-ibm-plex-sans-arabic";if(document.getElementById(t))return;const i=document.createElement("link");i.rel="preconnect",i.href="https://fonts.googleapis.com",document.head.appendChild(i);const s=document.createElement("link");s.id=t,s.rel="stylesheet",s.href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap",document.head.appendChild(s)}_announceStep(t){var n,o;const i=this._state;if(fe(t)===fe(i))return;clearTimeout(this._advanceTimer),this._focusHeading=!0,(t.step!==i.step||t.questionnaireStepIndex!==i.questionnaireStepIndex)&&this._emit("trade-in:step-change",{step:i.step,previousStep:t.step,questionKey:i.step===f.QUESTIONNAIRE?((o=(n=i.questionnaire)==null?void 0:n.steps[i.questionnaireStepIndex])==null?void 0:o.key)??null:null})}async _request(t,i,s){const n=this._run,o=()=>n===this._run;this.dispatch({type:"PENDING",scope:t,value:!0,productId:s});try{const a=await i();return o()?(this.dispatch({type:"PENDING",scope:t,value:!1,productId:s}),a.forEach(this.dispatch),!0):!1}catch(a){return o()&&(this.dispatch({type:"PENDING",scope:t,value:!1,productId:s}),this.dispatch({type:"ERROR",scope:t,key:Yt(a),productId:s}),this._emit("trade-in:error",{scope:t,status:(a==null?void 0:a.status)??null,code:(a==null?void 0:a.code)??null})),!1}}async _loadCatalog(){await this._request("catalog",async()=>{const[i,s]=await Promise.all([this._api.getProducts(),this._api.getQuestionnaire()]);return[{type:"PRODUCTS_LOADED",products:i},{type:"QUESTIONNAIRE_LOADED",questionnaire:s}]})&&(this._applyPreselection(),this._emit("trade-in:ready",{products:this._products.length}))}async _loadVariants(){const t=this._state.selectedProductId,i=await this._request("variants",async()=>[{type:"VARIANTS_LOADED",productId:t,variants:await this._api.getVariants(t)}],t),s=String(t)===String(this.productId)&&this.variantId;i&&s&&this._state.variants.some(n=>String(n.id)===String(s))&&this.dispatch({type:"SELECT_VARIANT",variantId:s})}_loadParts(){const t=this._state.selectedProductId;return this._request("parts",async()=>[{type:"PARTS_LOADED",productId:t,parts:await this._api.getParts(t)}],t)}_applyPreselection(){const t=this._products.some(i=>String(i.id)===String(this.productId));this.productId&&t&&this._state.step===f.DEVICE_SELECT&&!this._state.selectedProductId&&this.dispatch({type:"SELECT_PRODUCT",productId:this.productId})}_emit(t,i,s=!1){const n={"trade-in:accepted":"onaccepted","trade-in:rejected":"onrejected"}[t];return[t,n].filter(Boolean).map(o=>this.dispatchEvent(new CustomEvent(o,{detail:i,bubbles:!0,composed:!0,cancelable:s}))).every(Boolean)}get _products(){return wt(this._state.products,this.excludeBrands)}willUpdate(t){for(const[i,s]of Object.entries(Et))t.has(i)&&(this[i]?this.style.setProperty(s,this[i]):t.get(i)&&this.style.removeProperty(s));if(this.style.setProperty("--_ti-on-primary",this._onPrimaryColor()),t.has("customer")&&this.customer){const i=de.filter(s=>this.customer[s]!=null);this._state=qe(this._state,{type:"UPDATE_CUSTOMER",customer:Object.fromEntries(i.map(s=>[s,String(this.customer[s])]))})}}updated(t){t.has("apiBase")||t.has("clientId")?(this._run++,this._api=new gt(this.apiBase??"",this.clientId??""),this._loadCatalog()):t.has("productId")&&this._applyPreselection(),this._focusHeading&&(this._focusHeading=!1,this._moveToHeading())}_moveToHeading(){var i;(i=this.renderRoot.querySelector(".ti-title"))==null||i.focus({preventScroll:!0});const t=this.renderRoot.querySelector(".ti-card");t&&t.getBoundingClientRect().top<0&&t.scrollIntoView({block:"start"})}_onPrimaryColor(){const t=Tt(getComputedStyle(this).getPropertyValue("--ti-primary").trim());return t?Ct(t):"#ffffff"}render(){const t=this._state,i=z(this.language||this.lang),s=Ft(i,this.messages),n=Math.round(bt(t)*100),o=Wt[t.step]({state:t,dispatch:this.dispatch,t:s,translateStep:a=>zt(a,i,this.messages),money:xt(this.locale||(i==="ar"?"ar-EG-u-nu-latn":"en"),this.currency??s("currency")),products:this._products,hideBreakdown:this.hideBreakdown,phonePattern:Ue(this.phonePattern),autoAdvance:this._advance,retry:this._retry,submit:this._submit,decide:this._decide});return p`
            <div
                class="ti-card"
                part="card"
                lang=${i}
                dir=${jt(i)?"rtl":"ltr"}
                @keydown=${()=>{this._pointerUsed=!1}}
            >
                <slot name="header"></slot>
                ${this.hideProgress?u:p`
                          <div
                              class="ti-progress"
                              part="progress"
                              role="progressbar"
                              aria-label=${s("progress")}
                              aria-valuemin="0"
                              aria-valuemax="100"
                              aria-valuenow=${n}
                          >
                              <div class="ti-progress-bar" part="progress-bar" .style=${`width:${Math.max(n,4)}%`}></div>
                          </div>
                      `}
                ${mt(fe(t),o)}
                <slot name="footer"></slot>
            </div>
        `}}return A(ee,"styles",ft),A(ee,"properties",{apiBase:{attribute:"api-base",type:String},clientId:{attribute:"client-id",type:String},language:{type:String},lang:{type:String},theme:{type:String,reflect:!0},primaryColor:{attribute:"primary-color",type:String},backgroundColor:{attribute:"background-color",type:String},textColor:{attribute:"text-color",type:String},radius:{type:String},maxWidth:{attribute:"max-width",type:String},fontFamily:{attribute:"font-family",type:String},messages:{converter:He,hasChanged:Me},currency:{type:String},locale:{type:String},hideProgress:{attribute:"hide-progress",type:Boolean},hideBreakdown:{attribute:"hide-breakdown",type:Boolean},productId:{attribute:"product-id",type:String},variantId:{attribute:"variant-id",type:String},excludeBrands:{attribute:"exclude-brands",type:String},customer:{converter:He,hasChanged:Me},phonePattern:{attribute:"phone-pattern",type:String},autoAdvance:{attribute:"auto-advance",type:Boolean}}),customElements.get("trade-in-calculator")||customElements.define("trade-in-calculator",ee),_.TradeInCalculator=ee,Object.defineProperty(_,Symbol.toStringTag,{value:"Module"}),_}({});
