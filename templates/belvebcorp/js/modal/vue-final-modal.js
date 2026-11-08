(() => {
  // js/modal/vue-shim.js
  var Vue = BX.Vue3;
  var Fragment = Vue.Fragment;
  var TransitionGroup = Vue.TransitionGroup;
  var customRef = Vue.customRef;
  var effectScope = Vue.effectScope;
  var getCurrentScope = Vue.getCurrentScope;
  var isReactive = Vue.isReactive;
  var isReadonly = Vue.isReadonly;
  var isRef = Vue.isRef;
  var onBeforeMount = Vue.onBeforeMount;
  var onBeforeUpdate = Vue.onBeforeUpdate;
  var onScopeDispose = Vue.onScopeDispose;
  var onUnmounted = Vue.onUnmounted;
  var onUpdated = Vue.onUpdated;
  var shallowReadonly = Vue.shallowReadonly;
  var toRaw = Vue.toRaw;
  var toRefs = Vue.toRefs;
  var watchEffect = Vue.watchEffect;
  var Teleport = Vue.Teleport;
  var Transition = Vue.Transition;
  var computed = Vue.computed;
  var createBlock = Vue.createBlock;
  var createCommentVNode = Vue.createCommentVNode;
  var createElementBlock = Vue.createElementBlock;
  var createVNode = Vue.createVNode;
  var defineComponent = Vue.defineComponent;
  var getCurrentInstance = Vue.getCurrentInstance;
  var h = Vue.h;
  var hasInjectionContext = Vue.hasInjectionContext;
  var inject = Vue.inject;
  var markRaw = Vue.markRaw;
  var mergeProps = Vue.mergeProps;
  var nextTick = Vue.nextTick;
  var normalizeClass = Vue.normalizeClass;
  var normalizeStyle = Vue.normalizeStyle;
  var onBeforeUnmount = Vue.onBeforeUnmount;
  var onMounted = Vue.onMounted;
  var openBlock = Vue.openBlock;
  var provide = Vue.provide;
  var reactive = Vue.reactive;
  var readonly = Vue.readonly;
  var ref = Vue.ref;
  var renderSlot = Vue.renderSlot;
  var shallowReactive = Vue.shallowReactive;
  var shallowRef = Vue.shallowRef;
  var ssrContextKey = Vue.ssrContextKey;
  var toHandlers = Vue.toHandlers;
  var toRef = Vue.toRef;
  var toValue = Vue.toValue;
  var unref = Vue.unref;
  var useAttrs = Vue.useAttrs;
  var vShow = Vue.vShow;
  var warn = Vue.warn;
  var watch = Vue.watch;
  var withCtx = Vue.withCtx;
  var withDirectives = Vue.withDirectives;
  var withKeys = Vue.withKeys;
  var withModifiers = Vue.withModifiers;

  // node_modules/vue-use-template/dist/index.mjs
  var isClient = typeof window !== "undefined" && typeof document !== "undefined";
  var markedServer = false;
  function isBrowser() {
    return isClient && !markedServer;
  }
  function createInstanceResolver(key) {
    let active;
    return {
      resolve(explicit) {
        if (explicit) return explicit;
        if (hasInjectionContext()) {
          const injected = inject(key, null);
          if (injected) return injected;
        }
        return isBrowser() ? active : void 0;
      },
      setActive(instance) {
        active = instance;
      }
    };
  }
  function isTemplate(template) {
    const _template = unref(template);
    if (typeof _template === "object" && _template !== null) return "component" in _template;
    else return false;
  }
  function templateToVNodeFn(template) {
    const key = /* @__PURE__ */ Symbol("vNodeFnKey");
    return () => {
      const _template = unref(toValue(template));
      const attrs = mergeTemplateAttrs(_template);
      Object.assign(attrs, { key });
      return h(unref(_template.component), attrs, getSlots(unref(_template.slots)));
    };
  }
  function getSlots(slots) {
    if (!slots) return void 0;
    return objectEntries(slots).reduce((acc, cur) => {
      const slotName = cur[0];
      const slot = cur[1];
      if (typeof slot === "string") acc[slotName] = () => h("div", { innerHTML: slot });
      else if (isTemplate(slot)) acc[slotName] = () => h(slot.component, mergeTemplateAttrs(slot), slot.slots ? getSlots(slot.slots) : void 0);
      else acc[slotName] = () => h(slot);
      return acc;
    }, {});
  }
  function mergeTemplateAttrs(template) {
    const _template = toValue(template);
    return {
      ...unrefValues(toValue(_template?.attrs)),
      ...toValue(_template?.props),
      ...toValue(_template?.emits)
    };
  }
  function unrefValues(attrs) {
    return Object.fromEntries(Object.entries(attrs ?? {}).map(([name, value]) => [name, unref(value)]));
  }
  function objectEntries(object) {
    return Object.entries(object);
  }
  var templateStateKey = /* @__PURE__ */ Symbol("vue-use-template");
  var stateResolver = /* @__PURE__ */ createInstanceResolver(templateStateKey);
  function createProvider() {
    return { vNodeFns: shallowReactive(/* @__PURE__ */ new Set()) };
  }
  var clientProviders = /* @__PURE__ */ new WeakSet();
  function createTemplateState() {
    const clientProvider = createProvider();
    clientProviders.add(clientProvider);
    const serverProviders = /* @__PURE__ */ new WeakMap();
    const state = {
      install(app) {
        app.provide(templateStateKey, state);
        stateResolver.setActive(state);
      },
      resolveProvider() {
        const ssrContext = hasInjectionContext() ? inject(ssrContextKey, null) : null;
        if (!ssrContext) return (getCurrentInstance() ? isClient : isBrowser()) ? clientProvider : void 0;
        let provider = serverProviders.get(ssrContext);
        if (!provider) {
          provider = createProvider();
          serverProviders.set(ssrContext, provider);
        }
        return provider;
      }
    };
    return state;
  }
  var ignoredOnServer = /* @__PURE__ */ new WeakSet();
  function useHydrating() {
    const hydrating = ref(Boolean(getCurrentInstance()?.vnode.el?.isConnected));
    if (hydrating.value) onMounted(() => {
      hydrating.value = false;
    });
    return hydrating;
  }
  function renderTemplates(provider, hydrating) {
    const vNodeFns = [...provider?.vNodeFns ?? []];
    return (hydrating.value ? vNodeFns.filter((vNodeFn) => !ignoredOnServer.has(vNodeFn)) : vNodeFns).map((vNodeFn) => vNodeFn());
  }
  function createTemplateOutlet(state) {
    return defineComponent({
      name: "TemplateOutlet",
      setup() {
        const provider = state.resolveProvider();
        const hydrating = useHydrating();
        return () => renderTemplates(provider, hydrating);
      }
    });
  }

  // node_modules/@vueuse/shared/dist/index.js
  function tryOnScopeDispose(fn, failSilently) {
    if (getCurrentScope()) {
      onScopeDispose(fn, failSilently);
      return true;
    }
    return false;
  }
  var isClient2 = typeof window !== "undefined" && typeof document !== "undefined";
  var isWorker = typeof WorkerGlobalScope !== "undefined" && globalThis instanceof WorkerGlobalScope;
  var notNullish = (val) => val != null;
  var toString = Object.prototype.toString;
  var isObject = (val) => toString.call(val) === "[object Object]";
  function toArray(value) {
    return Array.isArray(value) ? value : [value];
  }
  function cacheStringFunction(fn) {
    const cache = /* @__PURE__ */ Object.create(null);
    return ((str) => {
      return cache[str] || (cache[str] = fn(str));
    });
  }
  var hyphenateRE = /\B([A-Z])/g;
  var hyphenate = cacheStringFunction((str) => str.replace(hyphenateRE, "-$1").toLowerCase());
  var camelizeRE = /-(\w)/g;
  var camelize = cacheStringFunction((str) => {
    return str.replace(camelizeRE, (_, c) => c ? c.toUpperCase() : "");
  });
  function watchImmediate(source, cb, options) {
    return watch(source, cb, {
      ...options,
      immediate: true
    });
  }

  // node_modules/@vueuse/core/dist/index.js
  var defaultWindow = isClient2 ? window : void 0;
  var defaultDocument = isClient2 ? window.document : void 0;
  var defaultNavigator = isClient2 ? window.navigator : void 0;
  var defaultLocation = isClient2 ? window.location : void 0;
  function unrefElement(elRef) {
    var _$el;
    const plain = toValue(elRef);
    return (_$el = plain === null || plain === void 0 ? void 0 : plain.$el) !== null && _$el !== void 0 ? _$el : plain;
  }
  function useEventListener(...args) {
    const register = (el, event, listener, options) => {
      el.addEventListener(event, listener, options);
      return () => el.removeEventListener(event, listener, options);
    };
    const firstParamTargets = computed(() => {
      const test = toArray(toValue(args[0])).filter((e) => e != null);
      return test.every((e) => typeof e !== "string") ? test : void 0;
    });
    return watchImmediate(() => {
      var _firstParamTargets$va, _firstParamTargets$va2;
      return [
        (_firstParamTargets$va = (_firstParamTargets$va2 = firstParamTargets.value) === null || _firstParamTargets$va2 === void 0 ? void 0 : _firstParamTargets$va2.map((e) => unrefElement(e))) !== null && _firstParamTargets$va !== void 0 ? _firstParamTargets$va : [defaultWindow].filter((e) => e != null),
        toArray(toValue(firstParamTargets.value ? args[1] : args[0])),
        toArray(unref(firstParamTargets.value ? args[2] : args[1])),
        toValue(firstParamTargets.value ? args[3] : args[2])
      ];
    }, ([raw_targets, raw_events, raw_listeners, raw_options], _, onCleanup) => {
      if (!(raw_targets === null || raw_targets === void 0 ? void 0 : raw_targets.length) || !(raw_events === null || raw_events === void 0 ? void 0 : raw_events.length) || !(raw_listeners === null || raw_listeners === void 0 ? void 0 : raw_listeners.length)) return;
      const optionsClone = isObject(raw_options) ? { ...raw_options } : raw_options;
      const cleanups = raw_targets.flatMap((el) => raw_events.flatMap((event) => raw_listeners.map((listener) => register(el, event, listener, optionsClone))));
      onCleanup(() => {
        cleanups.forEach((fn) => fn());
      });
    }, { flush: "post" });
  }
  var DEFAULT_UNITS = [
    {
      max: 6e4,
      value: 1e3,
      name: "second"
    },
    {
      max: 276e4,
      value: 6e4,
      name: "minute"
    },
    {
      max: 72e6,
      value: 36e5,
      name: "hour"
    },
    {
      max: 5184e5,
      value: 864e5,
      name: "day"
    },
    {
      max: 24192e5,
      value: 6048e5,
      name: "week"
    },
    {
      max: 28512e6,
      value: 2592e6,
      name: "month"
    },
    {
      max: Number.POSITIVE_INFINITY,
      value: 31536e6,
      name: "year"
    }
  ];

  // node_modules/tabbable/dist/index.esm.js
  var candidateSelectors = ["input:not([inert]):not([inert] *)", "select:not([inert]):not([inert] *)", "textarea:not([inert]):not([inert] *)", "a[href]:not([inert]):not([inert] *)", "area[href]:not([inert]):not([inert] *)", "button:not([inert]):not([inert] *)", "[tabindex]:not(slot):not([inert]):not([inert] *)", "audio[controls]:not([inert]):not([inert] *)", "video[controls]:not([inert]):not([inert] *)", '[contenteditable]:not([contenteditable="false"]):not([inert]):not([inert] *)', "details>summary:first-of-type:not([inert]):not([inert] *)", "details:not([inert]):not([inert] *)"];
  var candidateSelector = /* @__PURE__ */ candidateSelectors.join(",");
  var NoElement = typeof Element === "undefined";
  var matches = NoElement ? function() {
  } : Element.prototype.matches || Element.prototype.msMatchesSelector || Element.prototype.webkitMatchesSelector;
  var getRootNode = !NoElement && Element.prototype.getRootNode ? function(element) {
    return element == null || element.getRootNode == null ? void 0 : element.getRootNode();
  } : function(element) {
    return element == null ? void 0 : element.ownerDocument;
  };
  var _isInert = function isInert(node, lookUp) {
    if (lookUp === void 0) {
      lookUp = true;
    }
    var inertAtt = node == null || node.getAttribute == null ? void 0 : node.getAttribute("inert");
    var inert = inertAtt === "" || inertAtt === "true";
    var result = inert || lookUp && node && // closest does not exist on shadow roots, so we fall back to a manual
    // lookup upward, in case it is not defined.
    (typeof node.closest === "function" ? node.closest("[inert]") : _isInert(node.parentNode));
    return result;
  };
  var isContentEditable = function isContentEditable2(node) {
    var _node$getAttribute;
    var attValue = node == null || node.getAttribute == null || (_node$getAttribute = node.getAttribute("contenteditable")) == null ? void 0 : _node$getAttribute.toLowerCase();
    return attValue === "" || attValue === "true" || attValue === "plaintext-only";
  };
  var getCandidates = function getCandidates2(el, includeContainer, filter) {
    if (_isInert(el)) {
      return [];
    }
    var candidates = Array.prototype.slice.apply(el.querySelectorAll(candidateSelector));
    if (includeContainer && matches.call(el, candidateSelector)) {
      candidates.unshift(el);
    }
    candidates = candidates.filter(filter);
    return candidates;
  };
  var _getCandidatesIteratively = function getCandidatesIteratively(elements, includeContainer, options) {
    var candidates = [];
    var elementsToCheck = Array.from(elements);
    while (elementsToCheck.length) {
      var element = elementsToCheck.shift();
      if (_isInert(element, false)) {
        continue;
      }
      if (element.tagName === "SLOT") {
        var assigned = element.assignedElements();
        var content = assigned.length ? assigned : element.children;
        var nestedCandidates = _getCandidatesIteratively(content, true, options);
        if (options.flatten) {
          candidates.push.apply(candidates, nestedCandidates);
        } else {
          candidates.push({
            scopeParent: element,
            candidates: nestedCandidates
          });
        }
      } else {
        var validCandidate = matches.call(element, candidateSelector);
        if (validCandidate && options.filter(element) && (includeContainer || !elements.includes(element))) {
          candidates.push(element);
        }
        var shadowRoot = element.shadowRoot || // check for an undisclosed shadow
        typeof options.getShadowRoot === "function" && options.getShadowRoot(element);
        var validShadowRoot = !_isInert(shadowRoot, false) && (!options.shadowRootFilter || options.shadowRootFilter(element));
        if (shadowRoot && validShadowRoot) {
          var _nestedCandidates = _getCandidatesIteratively(shadowRoot === true ? element.children : shadowRoot.children, true, options);
          if (options.flatten) {
            candidates.push.apply(candidates, _nestedCandidates);
          } else {
            candidates.push({
              scopeParent: element,
              candidates: _nestedCandidates
            });
          }
        } else {
          elementsToCheck.unshift.apply(elementsToCheck, element.children);
        }
      }
    }
    return candidates;
  };
  var hasTabIndex = function hasTabIndex2(node) {
    return !isNaN(parseInt(node.getAttribute("tabindex"), 10));
  };
  var getTabIndex = function getTabIndex2(node) {
    if (!node) {
      throw new Error("No node provided");
    }
    if (node.tabIndex < 0) {
      if ((/^(AUDIO|VIDEO|DETAILS)$/.test(node.tagName) || isContentEditable(node)) && !hasTabIndex(node)) {
        return 0;
      }
    }
    return node.tabIndex;
  };
  var getSortOrderTabIndex = function getSortOrderTabIndex2(node, isScope) {
    var tabIndex = getTabIndex(node);
    if (tabIndex < 0 && isScope && !hasTabIndex(node)) {
      return 0;
    }
    return tabIndex;
  };
  var sortOrderedTabbables = function sortOrderedTabbables2(a, b) {
    return a.tabIndex === b.tabIndex ? a.documentOrder - b.documentOrder : a.tabIndex - b.tabIndex;
  };
  var isInput = function isInput2(node) {
    return node.tagName === "INPUT";
  };
  var isHiddenInput = function isHiddenInput2(node) {
    return isInput(node) && node.type === "hidden";
  };
  var isDetailsWithSummary = function isDetailsWithSummary2(node) {
    var r = node.tagName === "DETAILS" && Array.prototype.slice.apply(node.children).some(function(child) {
      return child.tagName === "SUMMARY";
    });
    return r;
  };
  var getCheckedRadio = function getCheckedRadio2(nodes, form) {
    for (var i = 0; i < nodes.length; i++) {
      if (nodes[i].checked && nodes[i].form === form) {
        return nodes[i];
      }
    }
  };
  var isTabbableRadio = function isTabbableRadio2(node) {
    if (!node.name) {
      return true;
    }
    var radioScope = node.form || getRootNode(node);
    var queryRadios = function queryRadios2(name) {
      return radioScope.querySelectorAll('input[type="radio"][name="' + name + '"]');
    };
    var radioSet;
    if (typeof window !== "undefined" && typeof window.CSS !== "undefined" && typeof window.CSS.escape === "function") {
      radioSet = queryRadios(window.CSS.escape(node.name));
    } else {
      try {
        radioSet = queryRadios(node.name);
      } catch (err) {
        console.error("Looks like you have a radio button with a name attribute containing invalid CSS selector characters and need the CSS.escape polyfill: %s", err.message);
        return false;
      }
    }
    var checked = getCheckedRadio(radioSet, node.form);
    return !checked || checked === node;
  };
  var isRadio = function isRadio2(node) {
    return isInput(node) && node.type === "radio";
  };
  var isNonTabbableRadio = function isNonTabbableRadio2(node) {
    return isRadio(node) && !isTabbableRadio(node);
  };
  var isNodeAttached = function isNodeAttached2(node) {
    var _nodeRoot;
    var nodeRoot = node && getRootNode(node);
    var nodeRootHost = (_nodeRoot = nodeRoot) == null ? void 0 : _nodeRoot.host;
    var attached = false;
    if (nodeRoot && nodeRoot !== node) {
      var _nodeRootHost, _node$ownerDocument;
      attached = !!((_nodeRootHost = nodeRootHost) != null && (_nodeRootHost = _nodeRootHost.ownerDocument) != null && _nodeRootHost.contains(nodeRootHost) || node != null && (_node$ownerDocument = node.ownerDocument) != null && _node$ownerDocument.contains(node));
      while (!attached && nodeRootHost) {
        var _nodeRoot2, _nodeRootHost2;
        nodeRoot = getRootNode(nodeRootHost);
        nodeRootHost = (_nodeRoot2 = nodeRoot) == null ? void 0 : _nodeRoot2.host;
        attached = !!((_nodeRootHost2 = nodeRootHost) != null && (_nodeRootHost2 = _nodeRootHost2.ownerDocument) != null && _nodeRootHost2.contains(nodeRootHost));
      }
    }
    return attached;
  };
  var isZeroArea = function isZeroArea2(node) {
    var _node$getBoundingClie = node.getBoundingClientRect(), width = _node$getBoundingClie.width, height = _node$getBoundingClie.height;
    return width === 0 && height === 0;
  };
  var isHidden = function isHidden2(node, _ref) {
    var displayCheck = _ref.displayCheck, getShadowRoot = _ref.getShadowRoot;
    if (displayCheck === "full-native") {
      if ("checkVisibility" in node) {
        var visible = node.checkVisibility({
          // Checking opacity might be desirable for some use cases, but natively,
          // opacity zero elements _are_ focusable and tabbable.
          checkOpacity: false,
          opacityProperty: false,
          contentVisibilityAuto: true,
          visibilityProperty: true,
          // This is an alias for `visibilityProperty`. Contemporary browsers
          // support both. However, this alias has wider browser support (Chrome
          // >= 105 and Firefox >= 106, vs. Chrome >= 121 and Firefox >= 122), so
          // we include it anyway.
          checkVisibilityCSS: true
        });
        return !visible;
      }
    }
    var _getComputedStyle = getComputedStyle(node), visibility = _getComputedStyle.visibility;
    if (visibility === "hidden" || visibility === "collapse") {
      return true;
    }
    var isDirectSummary = matches.call(node, "details>summary:first-of-type");
    var nodeUnderDetails = isDirectSummary ? node.parentElement : node;
    if (matches.call(nodeUnderDetails, "details:not([open]) *")) {
      return true;
    }
    if (!displayCheck || displayCheck === "full" || // full-native can run this branch when it falls through in case
    // Element#checkVisibility is unsupported
    displayCheck === "full-native" || displayCheck === "legacy-full") {
      if (typeof getShadowRoot === "function") {
        var originalNode = node;
        while (node) {
          var parentElement = node.parentElement;
          var rootNode = getRootNode(node);
          if (parentElement && !parentElement.shadowRoot && getShadowRoot(parentElement) === true) {
            return isZeroArea(node);
          } else if (node.assignedSlot) {
            node = node.assignedSlot;
          } else if (!parentElement && rootNode !== node.ownerDocument) {
            node = rootNode.host;
          } else {
            node = parentElement;
          }
        }
        node = originalNode;
      }
      if (isNodeAttached(node)) {
        return !node.getClientRects().length;
      }
      if (displayCheck !== "legacy-full") {
        return true;
      }
    } else if (displayCheck === "non-zero-area") {
      return isZeroArea(node);
    }
    return false;
  };
  var isDisabledFromFieldset = function isDisabledFromFieldset2(node) {
    if (/^(INPUT|BUTTON|SELECT|TEXTAREA)$/.test(node.tagName)) {
      var parentNode = node.parentElement;
      while (parentNode) {
        if (parentNode.tagName === "FIELDSET" && parentNode.disabled) {
          for (var i = 0; i < parentNode.children.length; i++) {
            var child = parentNode.children.item(i);
            if (child.tagName === "LEGEND") {
              return matches.call(parentNode, "fieldset[disabled] *") ? true : !child.contains(node);
            }
          }
          return true;
        }
        parentNode = parentNode.parentElement;
      }
    }
    return false;
  };
  var isNodeMatchingSelectorFocusable = function isNodeMatchingSelectorFocusable2(options, node) {
    if (node.disabled || isHiddenInput(node) || isHidden(node, options) || // For a details element with a summary, the summary element gets the focus
    isDetailsWithSummary(node) || isDisabledFromFieldset(node)) {
      return false;
    }
    return true;
  };
  var isNodeMatchingSelectorTabbable = function isNodeMatchingSelectorTabbable2(options, node) {
    if (isNonTabbableRadio(node) || getTabIndex(node) < 0 || !isNodeMatchingSelectorFocusable(options, node)) {
      return false;
    }
    return true;
  };
  var isShadowRootTabbable = function isShadowRootTabbable2(shadowHostNode) {
    var tabIndex = parseInt(shadowHostNode.getAttribute("tabindex"), 10);
    if (isNaN(tabIndex) || tabIndex >= 0) {
      return true;
    }
    return false;
  };
  var _sortByOrder = function sortByOrder(candidates) {
    var regularTabbables = [];
    var orderedTabbables = [];
    candidates.forEach(function(item, i) {
      var isScope = !!item.scopeParent;
      var element = isScope ? item.scopeParent : item;
      var candidateTabindex = getSortOrderTabIndex(element, isScope);
      var elements = isScope ? _sortByOrder(item.candidates) : element;
      if (candidateTabindex === 0) {
        isScope ? regularTabbables.push.apply(regularTabbables, elements) : regularTabbables.push(element);
      } else {
        orderedTabbables.push({
          documentOrder: i,
          tabIndex: candidateTabindex,
          item,
          isScope,
          content: elements
        });
      }
    });
    return orderedTabbables.sort(sortOrderedTabbables).reduce(function(acc, sortable) {
      sortable.isScope ? acc.push.apply(acc, sortable.content) : acc.push(sortable.content);
      return acc;
    }, []).concat(regularTabbables);
  };
  var tabbable = function tabbable2(container, options) {
    options = options || {};
    var candidates;
    if (options.getShadowRoot) {
      candidates = _getCandidatesIteratively([container], options.includeContainer, {
        filter: isNodeMatchingSelectorTabbable.bind(null, options),
        flatten: false,
        getShadowRoot: options.getShadowRoot,
        shadowRootFilter: isShadowRootTabbable
      });
    } else {
      candidates = getCandidates(container, options.includeContainer, isNodeMatchingSelectorTabbable.bind(null, options));
    }
    return _sortByOrder(candidates);
  };
  var focusable = function focusable2(container, options) {
    options = options || {};
    var candidates;
    if (options.getShadowRoot) {
      candidates = _getCandidatesIteratively([container], options.includeContainer, {
        filter: isNodeMatchingSelectorFocusable.bind(null, options),
        flatten: true,
        getShadowRoot: options.getShadowRoot
      });
    } else {
      candidates = getCandidates(container, options.includeContainer, isNodeMatchingSelectorFocusable.bind(null, options));
    }
    return candidates;
  };
  var isTabbable = function isTabbable2(node, options) {
    options = options || {};
    if (!node) {
      throw new Error("No node provided");
    }
    if (matches.call(node, candidateSelector) === false) {
      return false;
    }
    return isNodeMatchingSelectorTabbable(options, node);
  };
  var focusableCandidateSelector = /* @__PURE__ */ candidateSelectors.concat("iframe:not([inert]):not([inert] *)").join(",");
  var isFocusable = function isFocusable2(node, options) {
    options = options || {};
    if (!node) {
      throw new Error("No node provided");
    }
    if (matches.call(node, focusableCandidateSelector) === false) {
      return false;
    }
    return isNodeMatchingSelectorFocusable(options, node);
  };

  // node_modules/focus-trap/dist/focus-trap.esm.js
  function _arrayLikeToArray(r, a) {
    (null == a || a > r.length) && (a = r.length);
    for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e];
    return n;
  }
  function _arrayWithoutHoles(r) {
    if (Array.isArray(r)) return _arrayLikeToArray(r);
  }
  function _createForOfIteratorHelper(r, e) {
    var t = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"];
    if (!t) {
      if (Array.isArray(r) || (t = _unsupportedIterableToArray(r)) || e) {
        t && (r = t);
        var n = 0, F = function() {
        };
        return {
          s: F,
          n: function() {
            return n >= r.length ? {
              done: true
            } : {
              done: false,
              value: r[n++]
            };
          },
          e: function(r2) {
            throw r2;
          },
          f: F
        };
      }
      throw new TypeError("Invalid attempt to iterate non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.");
    }
    var o, a = true, u = false;
    return {
      s: function() {
        t = t.call(r);
      },
      n: function() {
        var r2 = t.next();
        return a = r2.done, r2;
      },
      e: function(r2) {
        u = true, o = r2;
      },
      f: function() {
        try {
          a || null == t.return || t.return();
        } finally {
          if (u) throw o;
        }
      }
    };
  }
  function _defineProperty(e, r, t) {
    return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, {
      value: t,
      enumerable: true,
      configurable: true,
      writable: true
    }) : e[r] = t, e;
  }
  function _iterableToArray(r) {
    if ("undefined" != typeof Symbol && null != r[Symbol.iterator] || null != r["@@iterator"]) return Array.from(r);
  }
  function _nonIterableSpread() {
    throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.");
  }
  function ownKeys(e, r) {
    var t = Object.keys(e);
    if (Object.getOwnPropertySymbols) {
      var o = Object.getOwnPropertySymbols(e);
      r && (o = o.filter(function(r2) {
        return Object.getOwnPropertyDescriptor(e, r2).enumerable;
      })), t.push.apply(t, o);
    }
    return t;
  }
  function _objectSpread2(e) {
    for (var r = 1; r < arguments.length; r++) {
      var t = null != arguments[r] ? arguments[r] : {};
      r % 2 ? ownKeys(Object(t), true).forEach(function(r2) {
        _defineProperty(e, r2, t[r2]);
      }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function(r2) {
        Object.defineProperty(e, r2, Object.getOwnPropertyDescriptor(t, r2));
      });
    }
    return e;
  }
  function _toConsumableArray(r) {
    return _arrayWithoutHoles(r) || _iterableToArray(r) || _unsupportedIterableToArray(r) || _nonIterableSpread();
  }
  function _toPrimitive(t, r) {
    if ("object" != typeof t || !t) return t;
    var e = t[Symbol.toPrimitive];
    if (void 0 !== e) {
      var i = e.call(t, r);
      if ("object" != typeof i) return i;
      throw new TypeError("@@toPrimitive must return a primitive value.");
    }
    return ("string" === r ? String : Number)(t);
  }
  function _toPropertyKey(t) {
    var i = _toPrimitive(t, "string");
    return "symbol" == typeof i ? i : i + "";
  }
  function _unsupportedIterableToArray(r, a) {
    if (r) {
      if ("string" == typeof r) return _arrayLikeToArray(r, a);
      var t = {}.toString.call(r).slice(8, -1);
      return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0;
    }
  }
  var activeFocusTraps = {
    // Returns the trap from the top of the stack.
    getActiveTrap: function getActiveTrap(trapStack) {
      if ((trapStack === null || trapStack === void 0 ? void 0 : trapStack.length) > 0) {
        return trapStack[trapStack.length - 1];
      }
      return null;
    },
    // Pauses the currently active trap, then adds a new trap to the stack.
    activateTrap: function activateTrap(trapStack, trap) {
      var activeTrap = activeFocusTraps.getActiveTrap(trapStack);
      if (trap !== activeTrap) {
        activeFocusTraps.pauseTrap(trapStack);
      }
      var trapIndex = trapStack.indexOf(trap);
      if (trapIndex === -1) {
        trapStack.push(trap);
      } else {
        trapStack.splice(trapIndex, 1);
        trapStack.push(trap);
      }
    },
    // Removes the trap from the top of the stack, then unpauses the next trap down.
    deactivateTrap: function deactivateTrap(trapStack, trap) {
      var trapIndex = trapStack.indexOf(trap);
      if (trapIndex !== -1) {
        trapStack.splice(trapIndex, 1);
      }
      activeFocusTraps.unpauseTrap(trapStack);
    },
    // Pauses the trap at the top of the stack.
    pauseTrap: function pauseTrap(trapStack) {
      var activeTrap = activeFocusTraps.getActiveTrap(trapStack);
      activeTrap === null || activeTrap === void 0 || activeTrap._setPausedState(true);
    },
    // Unpauses the trap at the top of the stack.
    unpauseTrap: function unpauseTrap(trapStack) {
      var activeTrap = activeFocusTraps.getActiveTrap(trapStack);
      if (activeTrap && !activeTrap._isManuallyPaused()) {
        activeTrap._setPausedState(false);
      }
    }
  };
  var isSelectableInput = function isSelectableInput2(node) {
    return node.tagName && node.tagName.toLowerCase() === "input" && typeof node.select === "function";
  };
  var isEscapeEvent = function isEscapeEvent2(e) {
    return (e === null || e === void 0 ? void 0 : e.key) === "Escape" || (e === null || e === void 0 ? void 0 : e.key) === "Esc" || (e === null || e === void 0 ? void 0 : e.keyCode) === 27;
  };
  var isTabEvent = function isTabEvent2(e) {
    return (e === null || e === void 0 ? void 0 : e.key) === "Tab" || (e === null || e === void 0 ? void 0 : e.keyCode) === 9;
  };
  var isKeyForward = function isKeyForward2(e) {
    return isTabEvent(e) && !e.shiftKey;
  };
  var isKeyBackward = function isKeyBackward2(e) {
    return isTabEvent(e) && e.shiftKey;
  };
  var delay = function delay2(fn) {
    return setTimeout(fn, 0);
  };
  var valueOrHandler = function valueOrHandler2(value) {
    for (var _len = arguments.length, params = new Array(_len > 1 ? _len - 1 : 0), _key = 1; _key < _len; _key++) {
      params[_key - 1] = arguments[_key];
    }
    return typeof value === "function" ? value.apply(void 0, params) : value;
  };
  var getActualTarget = function getActualTarget2(event) {
    return event.target.shadowRoot && typeof event.composedPath === "function" ? event.composedPath()[0] : event.target;
  };
  var internalTrapStack = [];
  var createFocusTrap = function createFocusTrap2(elements, userOptions) {
    var doc = (userOptions === null || userOptions === void 0 ? void 0 : userOptions.document) || document;
    var trapStack = (userOptions === null || userOptions === void 0 ? void 0 : userOptions.trapStack) || internalTrapStack;
    var config = _objectSpread2({
      returnFocusOnDeactivate: true,
      escapeDeactivates: true,
      delayInitialFocus: true,
      delayReturnFocus: true,
      isolateSubtrees: false,
      isKeyForward,
      isKeyBackward
    }, userOptions);
    var state = {
      // containers given to createFocusTrap()
      /** @type {Array<HTMLElement>} */
      containers: [],
      // list of objects identifying tabbable nodes in `containers` in the trap
      // NOTE: it's possible that a group has no tabbable nodes if nodes get removed while the trap
      //  is active, but the trap should never get to a state where there isn't at least one group
      //  with at least one tabbable node in it (that would lead to an error condition that would
      //  result in an error being thrown)
      /** @type {Array<{
       *    container: HTMLElement,
       *    tabbableNodes: Array<HTMLElement>, // empty if none
       *    focusableNodes: Array<HTMLElement>, // empty if none
       *    posTabIndexesFound: boolean,
       *    firstTabbableNode: HTMLElement|undefined,
       *    lastTabbableNode: HTMLElement|undefined,
       *    firstDomTabbableNode: HTMLElement|undefined,
       *    lastDomTabbableNode: HTMLElement|undefined,
       *    nextTabbableNode: (node: HTMLElement, forward: boolean) => HTMLElement|undefined
       *  }>}
       */
      containerGroups: [],
      // same order/length as `containers` list
      // references to objects in `containerGroups`, but only those that actually have
      //  tabbable nodes in them
      // NOTE: same order as `containers` and `containerGroups`, but __not necessarily__
      //  the same length
      tabbableGroups: [],
      // references to nodes that are siblings to the ancestors of this trap's containers.
      /** @type {Set<HTMLElement>} */
      adjacentElements: /* @__PURE__ */ new Set(),
      // references to nodes that were inert or aria-hidden before the trap was activated.
      /** @type {Set<HTMLElement>} */
      alreadySilent: /* @__PURE__ */ new Set(),
      nodeFocusedBeforeActivation: null,
      mostRecentlyFocusedNode: null,
      active: false,
      paused: false,
      manuallyPaused: false,
      // timer ID for when delayInitialFocus is true and initial focus in this trap
      //  has been delayed during activation
      delayInitialFocusTimer: void 0,
      // the most recent KeyboardEvent for the configured nav key (typically [SHIFT+]TAB), if any
      recentNavEvent: void 0
    };
    var trap;
    var getOption = function getOption2(configOverrideOptions, optionName, configOptionName) {
      return configOverrideOptions && configOverrideOptions[optionName] !== void 0 ? configOverrideOptions[optionName] : config[configOptionName || optionName];
    };
    var findContainerIndex = function findContainerIndex2(element, event) {
      var composedPath = typeof (event === null || event === void 0 ? void 0 : event.composedPath) === "function" ? event.composedPath() : void 0;
      return state.containerGroups.findIndex(function(_ref) {
        var container = _ref.container, tabbableNodes = _ref.tabbableNodes;
        return container.contains(element) || // fall back to explicit tabbable search which will take into consideration any
        //  web components if the `tabbableOptions.getShadowRoot` option was used for
        //  the trap, enabling shadow DOM support in tabbable (`Node.contains()` doesn't
        //  look inside web components even if open)
        (composedPath === null || composedPath === void 0 ? void 0 : composedPath.includes(container)) || tabbableNodes.find(function(node) {
          return node === element;
        });
      });
    };
    var getNodeForOption = function getNodeForOption2(optionName) {
      var _ref2 = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {}, _ref2$hasFallback = _ref2.hasFallback, hasFallback = _ref2$hasFallback === void 0 ? false : _ref2$hasFallback, _ref2$params = _ref2.params, params = _ref2$params === void 0 ? [] : _ref2$params;
      var optionValue = config[optionName];
      if (typeof optionValue === "function") {
        optionValue = optionValue.apply(void 0, _toConsumableArray(params));
      }
      if (optionValue === true) {
        optionValue = void 0;
      }
      if (!optionValue) {
        if (optionValue === void 0 || optionValue === false) {
          return optionValue;
        }
        throw new Error("`".concat(optionName, "` was specified but was not a node, or did not return a node"));
      }
      var node = optionValue;
      if (typeof optionValue === "string") {
        try {
          node = doc.querySelector(optionValue);
        } catch (err) {
          throw new Error("`".concat(optionName, '` appears to be an invalid selector; error="').concat(err.message, '"'), {
            cause: err
          });
        }
        if (!node) {
          if (!hasFallback) {
            throw new Error("`".concat(optionName, "` as selector refers to no known node"));
          }
        }
      }
      return node;
    };
    var _getActiveElement = function getActiveElement(el) {
      var activeElement = el.activeElement;
      if (!activeElement) {
        return null;
      }
      if (activeElement.shadowRoot && activeElement.shadowRoot.activeElement !== null) {
        return _getActiveElement(activeElement.shadowRoot);
      }
      return activeElement;
    };
    var getInitialFocusNode = function getInitialFocusNode2() {
      var node = getNodeForOption("initialFocus", {
        hasFallback: true
      });
      if (node === false) {
        return false;
      }
      if (node === void 0 || node && !isFocusable(node, config.tabbableOptions)) {
        var activeElement = _getActiveElement(doc);
        if (findContainerIndex(activeElement) >= 0) {
          node = activeElement;
        } else {
          var firstTabbableGroup = state.tabbableGroups[0];
          var firstTabbableNode = firstTabbableGroup && firstTabbableGroup.firstTabbableNode;
          node = firstTabbableNode || getNodeForOption("fallbackFocus");
        }
      } else if (node === null) {
        node = getNodeForOption("fallbackFocus");
      }
      if (!node) {
        throw new Error("Your focus-trap needs to have at least one focusable element");
      }
      return node;
    };
    var updateTabbableNodes = function updateTabbableNodes2() {
      state.containerGroups = state.containers.map(function(container) {
        var tabbableNodes = tabbable(container, config.tabbableOptions);
        var focusableNodes = focusable(container, config.tabbableOptions);
        var firstTabbableNode = tabbableNodes.length > 0 ? tabbableNodes[0] : void 0;
        var lastTabbableNode = tabbableNodes.length > 0 ? tabbableNodes[tabbableNodes.length - 1] : void 0;
        var firstDomTabbableNode = focusableNodes.find(function(node) {
          return isTabbable(node);
        });
        var lastDomTabbableNode = focusableNodes.slice().reverse().find(function(node) {
          return isTabbable(node);
        });
        var posTabIndexesFound = !!tabbableNodes.find(function(node) {
          return getTabIndex(node) > 0;
        });
        return {
          container,
          tabbableNodes,
          focusableNodes,
          /** True if at least one node with positive `tabindex` was found in this container. */
          posTabIndexesFound,
          /** First tabbable node in container, __tabindex__ order; `undefined` if none. */
          firstTabbableNode,
          /** Last tabbable node in container, __tabindex__ order; `undefined` if none. */
          lastTabbableNode,
          // NOTE: DOM order is NOT NECESSARILY "document position" order, but figuring that out
          //  would require more than just https://developer.mozilla.org/en-US/docs/Web/API/Node/compareDocumentPosition
          //  because that API doesn't work with Shadow DOM as well as it should (@see
          //  https://github.com/whatwg/dom/issues/320) and since this first/last is only needed, so far,
          //  to address an edge case related to positive tabindex support, this seems like a much easier,
          //  "close enough most of the time" alternative for positive tabindexes which should generally
          //  be avoided anyway...
          /** First tabbable node in container, __DOM__ order; `undefined` if none. */
          firstDomTabbableNode,
          /** Last tabbable node in container, __DOM__ order; `undefined` if none. */
          lastDomTabbableNode,
          /**
           * Finds the __tabbable__ node that follows the given node in the specified direction,
           *  in this container, if any.
           * @param {HTMLElement} node
           * @param {boolean} [forward] True if going in forward tab order; false if going
           *  in reverse.
           * @returns {HTMLElement|undefined} The next tabbable node, if any.
           */
          nextTabbableNode: function nextTabbableNode(node) {
            var forward = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : true;
            var nodeIdx = tabbableNodes.indexOf(node);
            if (nodeIdx < 0) {
              if (forward) {
                return focusableNodes.slice(focusableNodes.indexOf(node) + 1).find(function(el) {
                  return isTabbable(el);
                });
              }
              return focusableNodes.slice(0, focusableNodes.indexOf(node)).reverse().find(function(el) {
                return isTabbable(el);
              });
            }
            return tabbableNodes[nodeIdx + (forward ? 1 : -1)];
          }
        };
      });
      state.tabbableGroups = state.containerGroups.filter(function(group) {
        return group.tabbableNodes.length > 0;
      });
      if (state.tabbableGroups.length <= 0 && !getNodeForOption("fallbackFocus")) {
        throw new Error("Your focus-trap must have at least one container with at least one tabbable node in it at all times");
      }
      if (state.containerGroups.find(function(g) {
        return g.posTabIndexesFound;
      }) && state.containerGroups.length > 1) {
        throw new Error("At least one node with a positive tabindex was found in one of your focus-trap's multiple containers. Positive tabindexes are only supported in single-container focus-traps.");
      }
    };
    var _tryFocus = function tryFocus(node) {
      if (node === false) {
        return;
      }
      if (node === _getActiveElement(doc)) {
        state.mostRecentlyFocusedNode = node;
        return;
      }
      if (!node || !node.focus) {
        _tryFocus(getInitialFocusNode());
        return;
      }
      node.focus({
        preventScroll: !!config.preventScroll
      });
      state.mostRecentlyFocusedNode = node;
      if (isSelectableInput(node)) {
        node.select();
      }
    };
    var getReturnFocusNode = function getReturnFocusNode2(previousActiveElement) {
      var node = getNodeForOption("setReturnFocus", {
        params: [previousActiveElement]
      });
      return node ? node : node === false ? false : previousActiveElement;
    };
    var findNextNavNode = function findNextNavNode2(_ref3) {
      var target = _ref3.target, event = _ref3.event, _ref3$isBackward = _ref3.isBackward, isBackward = _ref3$isBackward === void 0 ? false : _ref3$isBackward;
      target = target || getActualTarget(event);
      updateTabbableNodes();
      var destinationNode = null;
      if (state.tabbableGroups.length > 0) {
        var containerIndex = findContainerIndex(target, event);
        var containerGroup = containerIndex >= 0 ? state.containerGroups[containerIndex] : void 0;
        if (containerIndex < 0) {
          if (isBackward) {
            destinationNode = state.tabbableGroups[state.tabbableGroups.length - 1].lastTabbableNode;
          } else {
            destinationNode = state.tabbableGroups[0].firstTabbableNode;
          }
        } else if (isBackward) {
          var startOfGroupIndex = state.tabbableGroups.findIndex(function(_ref4) {
            var firstTabbableNode = _ref4.firstTabbableNode;
            return target === firstTabbableNode;
          });
          if (startOfGroupIndex < 0 && (containerGroup.container === target || isFocusable(target, config.tabbableOptions) && !isTabbable(target, config.tabbableOptions) && !containerGroup.nextTabbableNode(target, false))) {
            startOfGroupIndex = Math.max(0, state.tabbableGroups.findIndex(function(group) {
              return state.containerGroups.indexOf(group) >= containerIndex;
            }));
          }
          if (startOfGroupIndex >= 0) {
            var destinationGroupIndex = startOfGroupIndex === 0 ? state.tabbableGroups.length - 1 : startOfGroupIndex - 1;
            var destinationGroup = state.tabbableGroups[destinationGroupIndex];
            destinationNode = getTabIndex(target) >= 0 ? destinationGroup.lastTabbableNode : destinationGroup.lastDomTabbableNode;
          } else if (!isTabEvent(event)) {
            destinationNode = containerGroup.nextTabbableNode(target, false);
          }
        } else {
          var lastOfGroupIndex = state.tabbableGroups.findIndex(function(_ref5) {
            var lastTabbableNode = _ref5.lastTabbableNode;
            return target === lastTabbableNode;
          });
          if (lastOfGroupIndex < 0 && (containerGroup.container === target || isFocusable(target, config.tabbableOptions) && !isTabbable(target, config.tabbableOptions) && !containerGroup.nextTabbableNode(target))) {
            var nextGroupIndex = state.tabbableGroups.findIndex(function(group) {
              return state.containerGroups.indexOf(group) > containerIndex;
            });
            lastOfGroupIndex = nextGroupIndex > 0 ? nextGroupIndex - 1 : state.tabbableGroups.length - 1;
          }
          if (lastOfGroupIndex >= 0) {
            var _destinationGroupIndex = lastOfGroupIndex === state.tabbableGroups.length - 1 ? 0 : lastOfGroupIndex + 1;
            var _destinationGroup = state.tabbableGroups[_destinationGroupIndex];
            destinationNode = getTabIndex(target) >= 0 ? _destinationGroup.firstTabbableNode : _destinationGroup.firstDomTabbableNode;
          } else if (!isTabEvent(event)) {
            destinationNode = containerGroup.nextTabbableNode(target);
          }
        }
      } else {
        destinationNode = getNodeForOption("fallbackFocus");
      }
      return destinationNode;
    };
    var checkPointerDown = function checkPointerDown2(e) {
      var target = getActualTarget(e);
      if (findContainerIndex(target, e) >= 0) {
        return;
      }
      if (valueOrHandler(config.clickOutsideDeactivates, e)) {
        trap.deactivate({
          // NOTE: by setting `returnFocus: false`, deactivate() will do nothing,
          //  which will result in the outside click setting focus to the node
          //  that was clicked (and if not focusable, to "nothing"); by setting
          //  `returnFocus: true`, we'll attempt to re-focus the node originally-focused
          //  on activation (or the configured `setReturnFocus` node), whether the
          //  outside click was on a focusable node or not
          returnFocus: config.returnFocusOnDeactivate
        });
        return;
      }
      if (valueOrHandler(config.allowOutsideClick, e)) {
        return;
      }
      e.preventDefault();
    };
    var checkFocusIn = function checkFocusIn2(event) {
      var target = getActualTarget(event);
      var targetContained = findContainerIndex(target, event) >= 0;
      if (targetContained || target instanceof Document) {
        if (targetContained) {
          state.mostRecentlyFocusedNode = target;
        }
      } else {
        event.stopImmediatePropagation();
        var nextNode;
        var navAcrossContainers = true;
        if (state.mostRecentlyFocusedNode) {
          if (getTabIndex(state.mostRecentlyFocusedNode) > 0) {
            var mruContainerIdx = findContainerIndex(state.mostRecentlyFocusedNode);
            var tabbableNodes = state.containerGroups[mruContainerIdx].tabbableNodes;
            if (tabbableNodes.length > 0) {
              var mruTabIdx = tabbableNodes.findIndex(function(node) {
                return node === state.mostRecentlyFocusedNode;
              });
              if (mruTabIdx >= 0) {
                if (config.isKeyForward(state.recentNavEvent)) {
                  if (mruTabIdx + 1 < tabbableNodes.length) {
                    nextNode = tabbableNodes[mruTabIdx + 1];
                    navAcrossContainers = false;
                  }
                } else {
                  if (mruTabIdx - 1 >= 0) {
                    nextNode = tabbableNodes[mruTabIdx - 1];
                    navAcrossContainers = false;
                  }
                }
              }
            }
          } else {
            if (!state.containerGroups.some(function(g) {
              return g.tabbableNodes.some(function(n) {
                return getTabIndex(n) > 0;
              });
            })) {
              navAcrossContainers = false;
            }
          }
        } else {
          navAcrossContainers = false;
        }
        if (navAcrossContainers) {
          nextNode = findNextNavNode({
            // move FROM the MRU node, not event-related node (which will be the node that is
            //  outside the trap causing the focus escape we're trying to fix)
            target: state.mostRecentlyFocusedNode,
            isBackward: config.isKeyBackward(state.recentNavEvent)
          });
        }
        if (nextNode) {
          _tryFocus(nextNode);
        } else {
          _tryFocus(state.mostRecentlyFocusedNode || getInitialFocusNode());
        }
      }
      state.recentNavEvent = void 0;
    };
    var checkKeyNav = function checkKeyNav2(event) {
      var isBackward = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : false;
      state.recentNavEvent = event;
      var destinationNode = findNextNavNode({
        event,
        isBackward
      });
      if (destinationNode) {
        if (isTabEvent(event)) {
          event.preventDefault();
        }
        _tryFocus(destinationNode);
      }
    };
    var checkTabKey = function checkTabKey2(event) {
      if (config.isKeyForward(event) || config.isKeyBackward(event)) {
        checkKeyNav(event, config.isKeyBackward(event));
      }
    };
    var checkEscapeKey = function checkEscapeKey2(event) {
      if (isEscapeEvent(event) && valueOrHandler(config.escapeDeactivates, event) !== false) {
        event.preventDefault();
        trap.deactivate();
      }
    };
    var checkClick = function checkClick2(e) {
      var target = getActualTarget(e);
      if (findContainerIndex(target, e) >= 0) {
        return;
      }
      if (valueOrHandler(config.clickOutsideDeactivates, e)) {
        return;
      }
      if (valueOrHandler(config.allowOutsideClick, e)) {
        return;
      }
      e.preventDefault();
      e.stopImmediatePropagation();
    };
    var addListeners = function addListeners2() {
      if (!state.active) {
        return;
      }
      activeFocusTraps.activateTrap(trapStack, trap);
      var promise;
      if (config.delayInitialFocus) {
        promise = new Promise(function(resolve) {
          state.delayInitialFocusTimer = delay(function() {
            _tryFocus(getInitialFocusNode());
            resolve();
          });
        });
      } else {
        _tryFocus(getInitialFocusNode());
      }
      doc.addEventListener("focusin", checkFocusIn, true);
      doc.addEventListener("mousedown", checkPointerDown, {
        capture: true,
        passive: false
      });
      doc.addEventListener("touchstart", checkPointerDown, {
        capture: true,
        passive: false
      });
      doc.addEventListener("click", checkClick, {
        capture: true,
        passive: false
      });
      doc.addEventListener("keydown", checkTabKey, {
        capture: true,
        passive: false
      });
      doc.addEventListener("keydown", checkEscapeKey);
      return promise;
    };
    var collectAdjacentElements = function collectAdjacentElements2(containers) {
      if (state.active && !state.paused) {
        trap._setSubtreeIsolation(false);
      }
      state.adjacentElements.clear();
      state.alreadySilent.clear();
      var containerAncestors = /* @__PURE__ */ new Set();
      var adjacentElements = /* @__PURE__ */ new Set();
      var _iterator = _createForOfIteratorHelper(containers), _step;
      try {
        for (_iterator.s(); !(_step = _iterator.n()).done; ) {
          var container = _step.value;
          containerAncestors.add(container);
          var insideShadowRoot = typeof ShadowRoot !== "undefined" && container.getRootNode() instanceof ShadowRoot;
          var current = container;
          while (current) {
            containerAncestors.add(current);
            var parent = current.parentElement;
            var siblings = [];
            if (parent) {
              siblings = parent.children;
            } else if (!parent && insideShadowRoot) {
              siblings = current.getRootNode().children;
              parent = current.getRootNode().host;
              insideShadowRoot = typeof ShadowRoot !== "undefined" && parent.getRootNode() instanceof ShadowRoot;
            }
            var _iterator2 = _createForOfIteratorHelper(siblings), _step2;
            try {
              for (_iterator2.s(); !(_step2 = _iterator2.n()).done; ) {
                var child = _step2.value;
                adjacentElements.add(child);
              }
            } catch (err) {
              _iterator2.e(err);
            } finally {
              _iterator2.f();
            }
            current = parent;
          }
        }
      } catch (err) {
        _iterator.e(err);
      } finally {
        _iterator.f();
      }
      containerAncestors.forEach(function(el) {
        adjacentElements["delete"](el);
      });
      state.adjacentElements = adjacentElements;
    };
    var removeListeners = function removeListeners2() {
      if (!state.active) {
        return;
      }
      doc.removeEventListener("focusin", checkFocusIn, true);
      doc.removeEventListener("mousedown", checkPointerDown, true);
      doc.removeEventListener("touchstart", checkPointerDown, true);
      doc.removeEventListener("click", checkClick, true);
      doc.removeEventListener("keydown", checkTabKey, true);
      doc.removeEventListener("keydown", checkEscapeKey);
      return trap;
    };
    var checkDomRemoval = function checkDomRemoval2(mutations) {
      var focusedNode = state.mostRecentlyFocusedNode;
      if (!focusedNode) {
        return;
      }
      var isFocusedNodeRemoved = mutations.some(function(mutation) {
        var removedNodes = Array.from(mutation.removedNodes);
        return removedNodes.some(function(node) {
          return node === focusedNode || typeof node.contains === "function" && node.contains(focusedNode);
        });
      });
      if (isFocusedNodeRemoved && state.containers.some(function(container) {
        return container === null || container === void 0 ? void 0 : container.isConnected;
      })) {
        updateTabbableNodes();
        var initialFocusNode = getInitialFocusNode();
        _tryFocus(initialFocusNode);
      }
    };
    var mutationObserver = typeof window !== "undefined" && "MutationObserver" in window ? new MutationObserver(checkDomRemoval) : void 0;
    var updateObservedNodes = function updateObservedNodes2() {
      if (!mutationObserver) {
        return;
      }
      mutationObserver.disconnect();
      if (state.active && !state.paused) {
        state.containers.map(function(container) {
          mutationObserver.observe(container, {
            subtree: true,
            childList: true
          });
        });
      }
    };
    trap = {
      get active() {
        return state.active;
      },
      get paused() {
        return state.paused;
      },
      activate: function activate(activateOptions) {
        if (state.active) {
          return this;
        }
        var onActivate = getOption(activateOptions, "onActivate");
        var onPostActivate = getOption(activateOptions, "onPostActivate");
        var checkCanFocusTrap = getOption(activateOptions, "checkCanFocusTrap");
        var preexistingTrap = activeFocusTraps.getActiveTrap(trapStack);
        var revertState = false;
        if (preexistingTrap && !preexistingTrap.paused) {
          var _preexistingTrap$_set;
          (_preexistingTrap$_set = preexistingTrap._setSubtreeIsolation) === null || _preexistingTrap$_set === void 0 || _preexistingTrap$_set.call(preexistingTrap, false);
          revertState = true;
        }
        try {
          if (!checkCanFocusTrap) {
            updateTabbableNodes();
          }
          state.active = true;
          state.paused = false;
          state.nodeFocusedBeforeActivation = _getActiveElement(doc);
          onActivate === null || onActivate === void 0 || onActivate({
            trap
          });
          var finishActivation = function finishActivation2() {
            if (checkCanFocusTrap) {
              updateTabbableNodes();
            }
            var afterListeners = function afterListeners2() {
              trap._setSubtreeIsolation(true);
              updateObservedNodes();
              onPostActivate === null || onPostActivate === void 0 || onPostActivate({
                trap
              });
            };
            var listenersPromise = addListeners();
            if (listenersPromise) {
              listenersPromise.then(afterListeners);
            } else {
              afterListeners();
            }
          };
          if (checkCanFocusTrap) {
            checkCanFocusTrap(state.containers.concat()).then(finishActivation, finishActivation);
            return this;
          }
          finishActivation();
        } catch (error) {
          if (preexistingTrap === activeFocusTraps.getActiveTrap(trapStack) && revertState) {
            var _preexistingTrap$_set2;
            (_preexistingTrap$_set2 = preexistingTrap._setSubtreeIsolation) === null || _preexistingTrap$_set2 === void 0 || _preexistingTrap$_set2.call(preexistingTrap, true);
          }
          throw error;
        }
        return this;
      },
      deactivate: function deactivate(deactivateOptions) {
        if (!state.active) {
          return this;
        }
        var options = _objectSpread2({
          onDeactivate: config.onDeactivate,
          onPostDeactivate: config.onPostDeactivate,
          checkCanReturnFocus: config.checkCanReturnFocus
        }, deactivateOptions);
        clearTimeout(state.delayInitialFocusTimer);
        state.delayInitialFocusTimer = void 0;
        if (!state.paused) {
          trap._setSubtreeIsolation(false);
        }
        state.alreadySilent.clear();
        removeListeners();
        state.active = false;
        state.paused = false;
        updateObservedNodes();
        activeFocusTraps.deactivateTrap(trapStack, trap);
        var onDeactivate = getOption(options, "onDeactivate");
        var onPostDeactivate = getOption(options, "onPostDeactivate");
        var checkCanReturnFocus = getOption(options, "checkCanReturnFocus");
        var delayReturnFocus = getOption(options, "delayReturnFocus");
        var returnFocus = getOption(options, "returnFocus", "returnFocusOnDeactivate");
        onDeactivate === null || onDeactivate === void 0 || onDeactivate({
          trap
        });
        var completeDeactivation = function completeDeactivation2() {
          if (returnFocus) {
            _tryFocus(getReturnFocusNode(state.nodeFocusedBeforeActivation));
          }
          onPostDeactivate === null || onPostDeactivate === void 0 || onPostDeactivate({
            trap
          });
        };
        var finishDeactivation = function finishDeactivation2() {
          if (delayReturnFocus && returnFocus) {
            delay(completeDeactivation);
          } else {
            completeDeactivation();
          }
        };
        if (returnFocus && checkCanReturnFocus) {
          checkCanReturnFocus(getReturnFocusNode(state.nodeFocusedBeforeActivation)).then(finishDeactivation, finishDeactivation);
          return this;
        }
        finishDeactivation();
        return this;
      },
      pause: function pause(pauseOptions) {
        if (!state.active) {
          return this;
        }
        state.manuallyPaused = true;
        return this._setPausedState(true, pauseOptions);
      },
      unpause: function unpause(unpauseOptions) {
        if (!state.active) {
          return this;
        }
        state.manuallyPaused = false;
        if (trapStack[trapStack.length - 1] !== this) {
          return this;
        }
        return this._setPausedState(false, unpauseOptions);
      },
      updateContainerElements: function updateContainerElements(containerElements) {
        var elementsAsArray = [].concat(containerElements).filter(Boolean);
        state.containers = elementsAsArray.map(function(element) {
          return typeof element === "string" ? doc.querySelector(element) : element;
        });
        if (config.isolateSubtrees) {
          collectAdjacentElements(state.containers);
        }
        if (state.active) {
          updateTabbableNodes();
          if (!state.paused) {
            trap._setSubtreeIsolation(true);
          }
        }
        updateObservedNodes();
        return this;
      }
    };
    Object.defineProperties(trap, {
      _isManuallyPaused: {
        value: function value() {
          return state.manuallyPaused;
        }
      },
      _setPausedState: {
        value: function value(paused, options) {
          if (state.paused === paused) {
            return this;
          }
          state.paused = paused;
          if (paused) {
            var onPause = getOption(options, "onPause");
            var onPostPause = getOption(options, "onPostPause");
            onPause === null || onPause === void 0 || onPause({
              trap
            });
            removeListeners();
            trap._setSubtreeIsolation(false);
            updateObservedNodes();
            onPostPause === null || onPostPause === void 0 || onPostPause({
              trap
            });
          } else {
            var onUnpause = getOption(options, "onUnpause");
            var onPostUnpause = getOption(options, "onPostUnpause");
            onUnpause === null || onUnpause === void 0 || onUnpause({
              trap
            });
            var finishUnpause = function finishUnpause2() {
              updateTabbableNodes();
              var afterListeners = function afterListeners2() {
                trap._setSubtreeIsolation(true);
                updateObservedNodes();
                onPostUnpause === null || onPostUnpause === void 0 || onPostUnpause({
                  trap
                });
              };
              var listenersPromise = addListeners();
              if (listenersPromise) {
                listenersPromise.then(afterListeners);
              } else {
                afterListeners();
              }
            };
            finishUnpause();
          }
          return this;
        }
      },
      _setSubtreeIsolation: {
        value: function value(isEnabled) {
          if (config.isolateSubtrees) {
            state.adjacentElements.forEach(function(el) {
              var _el$getAttribute;
              if (isEnabled) {
                switch (config.isolateSubtrees) {
                  case "aria-hidden":
                    if (el.ariaHidden === "true" || ((_el$getAttribute = el.getAttribute("aria-hidden")) === null || _el$getAttribute === void 0 ? void 0 : _el$getAttribute.toLowerCase()) === "true") {
                      state.alreadySilent.add(el);
                    }
                    el.setAttribute("aria-hidden", "true");
                    break;
                  default:
                    if (el.inert || el.hasAttribute("inert")) {
                      state.alreadySilent.add(el);
                    }
                    el.setAttribute("inert", true);
                    break;
                }
              } else {
                if (state.alreadySilent.has(el)) ;
                else {
                  switch (config.isolateSubtrees) {
                    case "aria-hidden":
                      el.removeAttribute("aria-hidden");
                      break;
                    default:
                      el.removeAttribute("inert");
                      break;
                  }
                }
              }
            });
          }
        }
      }
    });
    trap.updateContainerElements(elements);
    return trap;
  };

  // node_modules/@vueuse/integrations/dist/useFocusTrap.js
  function useFocusTrap(target, options = {}) {
    let trap;
    const { immediate, ...focusTrapOptions } = options;
    const hasFocus = shallowRef(false);
    const isPaused = shallowRef(false);
    const activate = (opts) => trap && trap.activate(opts);
    const deactivate = (opts) => trap && trap.deactivate(opts);
    const pause = () => {
      if (trap) {
        trap.pause();
        isPaused.value = true;
      }
    };
    const unpause = () => {
      if (trap) {
        trap.unpause();
        isPaused.value = false;
      }
    };
    const targets = computed(() => {
      const _targets = toValue(target);
      return toArray(_targets).map((el) => {
        const _el = toValue(el);
        return typeof _el === "string" ? _el : unrefElement(_el);
      }).filter(notNullish);
    });
    watch(targets, (els) => {
      if (!els.length) return;
      if (!trap) {
        trap = createFocusTrap(els, {
          ...focusTrapOptions,
          onActivate(params) {
            hasFocus.value = true;
            if (options.onActivate) options.onActivate(params);
          },
          onDeactivate(params) {
            hasFocus.value = false;
            if (options.onDeactivate) options.onDeactivate(params);
          }
        });
        if (immediate) activate();
      } else {
        const isActive = trap === null || trap === void 0 ? void 0 : trap.active;
        trap === null || trap === void 0 || trap.updateContainerElements(els);
        if (!isActive && immediate) activate();
      }
    }, { flush: "post" });
    tryOnScopeDispose(() => deactivate());
    return {
      hasFocus,
      isPaused,
      activate,
      deactivate,
      pause,
      unpause
    };
  }

  // node_modules/@hunterliu/scroll-lock/dist/index.mjs
  var isClient3 = globalThis.window && typeof document !== "undefined";
  var isIOS2 = getIsIOS();
  function getIsIOS() {
    return isClient3 && !!globalThis.window?.navigator?.userAgent && (/iP(?:ad|hone|od)/.test(globalThis.window.navigator.userAgent) || globalThis.window?.navigator?.maxTouchPoints > 2 && /iPad|Macintosh/.test(globalThis.window?.navigator.userAgent));
  }
  function createScrollLock() {
    const lockStateMap2 = /* @__PURE__ */ new WeakMap();
    const lockedElementSet2 = /* @__PURE__ */ new Set();
    function lockScroll2(target, options) {
      if (!isBrowser2()) return;
      const el = resolveTarget(target);
      if (!el) return;
      return applyLock(el, options, {
        lockStateMap: lockStateMap2,
        lockedElementSet: lockedElementSet2
      });
    }
    function unlockScroll2(target, options) {
      if (!isBrowser2()) return;
      const force = options?.force ?? false;
      const el = resolveTarget(target);
      if (!el) return;
      const state = lockStateMap2.get(el);
      if (!state) return;
      if (force) {
        restoreElement(el, state, {
          lockedElementSet: lockedElementSet2,
          lockStateMap: lockStateMap2
        });
        return { count: 0 };
      }
      state.count -= 1;
      if (state.count <= 0) restoreElement(el, state, {
        lockedElementSet: lockedElementSet2,
        lockStateMap: lockStateMap2
      });
      return state;
    }
    function isScrollLocked2(target) {
      if (!isBrowser2()) return false;
      const el = resolveTarget(target);
      if (!el) return false;
      const state = lockStateMap2.get(el);
      return !!state && state.count > 0;
    }
    function clearAllScrollLocks2() {
      if (!isBrowser2()) return;
      for (const el of lockedElementSet2) {
        const state = lockStateMap2.get(el);
        if (state) restoreElement(el, state, {
          lockedElementSet: lockedElementSet2,
          lockStateMap: lockStateMap2
        });
      }
      lockedElementSet2.clear();
    }
    return {
      lockStateMap: lockStateMap2,
      lockedElementSet: lockedElementSet2,
      lockScroll: lockScroll2,
      unlockScroll: unlockScroll2,
      isScrollLocked: isScrollLocked2,
      clearAllScrollLocks: clearAllScrollLocks2
    };
  }
  var { lockStateMap, lockedElementSet, lockScroll, unlockScroll, isScrollLocked, clearAllScrollLocks } = createScrollLock();
  function applyLock(el, options, ctx) {
    let state = ctx.lockStateMap.get(el);
    if (!state) {
      state = {
        count: 0,
        originalOverflowX: el.style.overflowX,
        originalOverflowY: el.style.overflowY
      };
      if (isIOS2) state.stopTouchEventListener = listenTouches(el);
      state.stopWatchingStyle = watchStyle(el, state);
      ctx.lockStateMap.set(el, state);
      ctx.lockedElementSet.add(el);
    }
    if (state.count === 0) {
      if (options?.reserveScrollBarGap) reserveScrollBarGap(el, state);
      el.style.overflowX = "hidden";
      el.style.overflowY = "hidden";
    }
    state.count += 1;
    return state;
  }
  function restoreElement(el, state, ctx) {
    if (isIOS2) state.stopTouchEventListener?.();
    state.stopWatchingStyle?.();
    el.style.overflowX = state.originalOverflowX ?? "";
    el.style.overflowY = state.originalOverflowY ?? "";
    if (state.reservedScrollBarGap) {
      const { property, original } = state.reservedScrollBarGap;
      if (original) el.style.setProperty(property, original);
      else el.style.removeProperty(property);
    }
    ctx.lockStateMap.delete(el);
    ctx.lockedElementSet.delete(el);
  }
  function reserveScrollBarGap(el, state) {
    const gap = scrollBarGap(el);
    if (gap <= 0) return;
    const page = el === document.body || el === document.documentElement;
    if (globalThis.window.getComputedStyle(page ? document.documentElement : el).getPropertyValue("scrollbar-gutter").startsWith("stable")) return;
    if (!page && supportsStableGutter()) {
      reserve(el, state, "scrollbar-gutter", "stable", gap);
      return;
    }
    const property = !page && globalThis.window.getComputedStyle(el).direction === "rtl" ? "padding-left" : "padding-right";
    reserve(el, state, property, widenedPadding(el, property, gap), gap);
  }
  function reserve(el, state, property, value, width) {
    state.reservedScrollBarGap = {
      property,
      original: el.style.getPropertyValue(property),
      value,
      width
    };
    el.style.setProperty(property, value);
  }
  function widenedPadding(el, property, width) {
    return `${(Number.parseFloat(globalThis.window.getComputedStyle(el).getPropertyValue(property)) || 0) + width}px`;
  }
  function watchStyle(el, state) {
    const observer = new MutationObserver(() => {
      if (el.style.overflowX !== "hidden") {
        state.originalOverflowX = el.style.overflowX;
        el.style.overflowX = "hidden";
      }
      if (el.style.overflowY !== "hidden") {
        state.originalOverflowY = el.style.overflowY;
        el.style.overflowY = "hidden";
      }
      const gap = state.reservedScrollBarGap;
      if (gap && !el.style.getPropertyValue(gap.property)) {
        gap.original = "";
        if (gap.property !== "scrollbar-gutter") gap.value = widenedPadding(el, gap.property, gap.width);
        el.style.setProperty(gap.property, gap.value);
      }
    });
    observer.observe(el, {
      attributes: true,
      attributeFilter: ["style"]
    });
    return () => observer.disconnect();
  }
  function supportsStableGutter() {
    return typeof CSS !== "undefined" && CSS.supports("scrollbar-gutter", "stable");
  }
  function scrollBarGap(el) {
    if (el === document.body || el === document.documentElement) return globalThis.window.innerWidth - document.documentElement.clientWidth;
    if (!(el instanceof HTMLElement)) return 0;
    const style = globalThis.window.getComputedStyle(el);
    const borders = (Number.parseFloat(style.borderLeftWidth) || 0) + (Number.parseFloat(style.borderRightWidth) || 0);
    return el.offsetWidth - el.clientWidth - borders;
  }
  function resolveTarget(target) {
    if (!target) return document.body;
    if (typeof Window !== "undefined" && target instanceof Window) return target.document.documentElement;
    if (typeof Document !== "undefined" && target instanceof Document) return target.documentElement;
    if (target instanceof HTMLElement || target instanceof SVGElement) return target;
  }
  function isBrowser2() {
    return globalThis.window !== void 0 && typeof document !== "undefined";
  }
  function listenTouches(el) {
    let start = {
      x: 0,
      y: 0
    };
    let last = start;
    const onTouchStart = (event) => {
      const { touches } = event;
      const [first] = touches;
      if (touches.length === 1 && first) start = last = {
        x: first.clientX,
        y: first.clientY
      };
    };
    const onTouchMove = (event) => {
      const { touches } = event;
      const [first] = touches;
      if (!first || touches.length > 1) return;
      const point = {
        x: first.clientX,
        y: first.clientY
      };
      const horizontal = Math.abs(point.x - start.x) > Math.abs(point.y - start.y);
      const axis = horizontal ? "x" : "y";
      const delta = point[axis] - last[axis] || point[axis] - start[axis];
      last = point;
      if (canScroll(event.composedPath(), horizontal, delta, el)) return;
      event.preventDefault();
    };
    el.addEventListener("touchstart", onTouchStart, { passive: true });
    el.addEventListener("touchmove", onTouchMove, { passive: false });
    return () => {
      el.removeEventListener("touchstart", onTouchStart);
      el.removeEventListener("touchmove", onTouchMove);
    };
  }
  function canScroll(path, horizontal, delta, root) {
    for (const node of path) {
      if (node === root) return false;
      if (node instanceof Element && (horizontal ? canScrollX(node, delta) : canScrollY(node, delta))) return true;
    }
    return false;
  }
  var EDGE = 1;
  function canScrollY(el, delta) {
    if (!isScrollable(globalThis.window.getComputedStyle(el).overflowY, el.scrollHeight, el.clientHeight)) return false;
    return delta > 0 ? el.scrollTop >= EDGE : delta < 0 && el.scrollTop + el.clientHeight <= el.scrollHeight - EDGE;
  }
  function canScrollX(el, delta) {
    const style = globalThis.window.getComputedStyle(el);
    if (!isScrollable(style.overflowX, el.scrollWidth, el.clientWidth)) return false;
    const fromLeft = style.direction === "rtl" ? el.scrollLeft + el.scrollWidth - el.clientWidth : el.scrollLeft;
    return delta > 0 ? fromLeft >= EDGE : delta < 0 && fromLeft + el.clientWidth <= el.scrollWidth - EDGE;
  }
  function isScrollable(overflow, scrollSize, clientSize) {
    return (overflow === "auto" || overflow === "scroll") && scrollSize > clientSize;
  }

  // node_modules/vue-final-modal/dist/index.js
  var openers = /* @__PURE__ */ new WeakMap();
  function returnTarget(el) {
    while (el && !el.isConnected) {
      const modal = el.closest(".vfm");
      el = modal ? openers.get(modal) : void 0;
    }
    return el instanceof HTMLElement || el instanceof SVGElement ? el : false;
  }
  var pressed = null;
  var tracking = false;
  function lastPress() {
    trackPresses();
    return pressed?.isConnected ? pressed : null;
  }
  function trackPresses() {
    if (tracking) return;
    tracking = true;
    document.addEventListener("pointerdown", (e) => {
      pressed = e.target instanceof Element ? e.target.closest("button, a[href], input, select, textarea, summary, [tabindex], [contenteditable]") : null;
    }, true);
    document.addEventListener("click", () => {
      const clicked = pressed;
      setTimeout(() => {
        if (pressed === clicked) pressed = null;
      });
    }, true);
    document.addEventListener("keydown", () => {
      pressed = null;
    }, true);
  }
  function useFocusTrap$1(props, options) {
    if (props.focusTrap === false) return {
      focus() {
      },
      blur() {
      }
    };
    const { focusEl } = options;
    const allowOutsideClick = true;
    const escapeDeactivates = false;
    const fallbackFocus = () => focusEl.value?.querySelector(":scope > .vfm__content") ?? focusEl.value;
    const setReturnFocus = (previous) => returnTarget(focusEl.value && openers.get(focusEl.value)) || previous;
    const { hasFocus, activate, deactivate } = useFocusTrap(focusEl, {
      allowOutsideClick,
      escapeDeactivates,
      fallbackFocus,
      setReturnFocus,
      ...props.focusTrap
    });
    let pendingFrame;
    function cancelPendingFocus() {
      if (pendingFrame === void 0) return;
      cancelAnimationFrame(pendingFrame);
      pendingFrame = void 0;
    }
    function focus() {
      const opener = lastPress() ?? document.activeElement;
      if (focusEl.value && opener) openers.set(focusEl.value, opener);
      cancelPendingFocus();
      pendingFrame = requestAnimationFrame(() => {
        pendingFrame = void 0;
        activate();
      });
    }
    function blur() {
      cancelPendingFocus();
      if (hasFocus.value) deactivate();
    }
    return {
      focus,
      blur
    };
  }
  var vfmSymbol = /* @__PURE__ */ Symbol("vfm");
  function useVfmRequest(vfm) {
    const ssrContext = inject(ssrContextKey, null);
    if (!ssrContext) return;
    let request = vfm._requests.get(ssrContext);
    if (!request) {
      request = {
        containers: [],
        openedModals: [],
        openedModalOverlays: []
      };
      vfm._requests.set(ssrContext, request);
    }
    return request;
  }
  var vfmResolver = /* @__PURE__ */ createInstanceResolver(vfmSymbol);
  function missingVfmError() {
    return /* @__PURE__ */ new Error("[Vue Final Modal]: no active Vfm. Did you forget to install vfm?\n	const vfm = createVfm()\n	app.use(vfm)");
  }
  function createVfm() {
    const vfm = createVfmInstance();
    vfmResolver.setActive(vfm);
    return vfm;
  }
  function createVfmInstance() {
    if (typeof document !== "undefined") trackPresses();
    const modals = shallowReactive([]);
    const openedModals = shallowReactive([]);
    const openedModalOverlays = shallowReactive([]);
    const templates = createTemplateState();
    const vfm = markRaw({
      install(app) {
        app.provide(vfmSymbol, vfm);
        app.config.globalProperties.$vfm = vfm;
      },
      modals,
      openedModals,
      openedModalOverlays,
      get: (modalId) => modals.find((modal) => modal.value.modalId.value === modalId),
      toggle: ((modalId, show) => vfm.get(modalId)?.value.toggle(show)),
      open: (modalId) => vfm.toggle(modalId, true),
      close: (modalId) => vfm.toggle(modalId, false),
      closeAll: () => Promise.allSettled(openedModals.map((modal) => modal.value.toggle(false))),
      _templates: templates,
      _TemplateOutlet: createTemplateOutlet(templates),
      _containers: ref([]),
      _requests: /* @__PURE__ */ new WeakMap(),
      _dialogs: []
    });
    return vfm;
  }
  function useVfm() {
    const vfm = vfmResolver.resolve();
    if (!vfm) throw missingVfmError();
    return vfm;
  }
  var ModalsContainer = defineComponent({
    name: "ModalsContainer",
    inheritAttrs: false,
    setup() {
      const vfm = useVfm();
      const uid = /* @__PURE__ */ Symbol("ModalsContainer");
      const request = useVfmRequest(vfm);
      if (request) {
        request.containers.push(uid);
        return () => uid === request.containers[0] ? h(vfm._TemplateOutlet) : null;
      }
      const shouldMount = computed(() => uid === vfm._containers.value?.[0]);
      vfm._containers.value.push(uid);
      onBeforeUnmount(() => {
        vfm._containers.value = vfm._containers.value.filter((i) => i !== uid);
      });
      return () => shouldMount.value ? h(vfm._TemplateOutlet) : null;
    }
  });
  function useInternalExposed(props, options) {
    const { overlayVisible, status, toggle } = options;
    const modalId = toRef(() => props.modalId);
    const hideOverlay = toRef(() => props.hideOverlay);
    const overlayBehavior = toRef(() => props.overlayBehavior);
    return { modalExposed: computed(() => ({
      modalId,
      hideOverlay,
      overlayBehavior,
      overlayVisible,
      status,
      toggle
    })) };
  }
  function noop2() {
  }
  function createPending() {
    let resolve = noop2;
    return {
      promise: new Promise((settle) => resolve = settle),
      resolve
    };
  }
  function clamp2(val, min, max) {
    return val > max ? max : val < min ? min : val;
  }
  function arrayMoveItemToLast(arr, item) {
    arrayRemoveItem(arr, item);
    arr.push(item);
  }
  function arrayRemoveItem(arr, item) {
    const index = arr.indexOf(item);
    if (index !== -1) arr.splice(index, 1);
  }
  function createModalLifecycle(props, emit, transitions) {
    const state = ref(false);
    const status = ref("closed");
    let run = 0;
    let pending;
    let unmounted = false;
    const isOpen = computed({
      get: () => state.value,
      set(next) {
        if (next === state.value) return;
        let stopped = false;
        if (next) emit("beforeOpen", { stop: () => stopped = true });
        else emit("beforeClose", { stop: () => stopped = true });
        if (stopped) {
          emit("update:modelValue", !next);
          emit("_stopped", next);
          resolveToggle("stopped");
          return;
        }
        change(next);
      }
    });
    function change(next) {
      if (pending && pending.show !== next) resolveToggle("toggled-again");
      state.value = next;
      setStatus(next ? "opening" : "closing");
      if (!unmounted) transition(next);
      if (next !== props.modelValue) emit("update:modelValue", next);
    }
    function reportClosed() {
      if (state.value) change(false);
    }
    watch(() => props.modelValue, (next) => {
      isOpen.value = !!next;
    });
    onBeforeUnmount(() => {
      unmounted = true;
      run++;
      setStatus("closed");
      resolveToggle("destroyed");
    });
    function transition(opening) {
      const current = ++run;
      function done() {
        if (current !== run) return;
        setStatus(opening ? "opened" : "closed");
        if (opening) {
          emit("opened");
          emit("_opened");
        } else {
          emit("closed");
          emit("_closed");
        }
        resolveToggle(opening ? "opened" : "closed");
      }
      if (opening) transitions.open(done);
      else transitions.close(done);
    }
    function setStatus(next) {
      if (next === status.value) return;
      status.value = next;
      emit("_status", next);
    }
    function resolveToggle(result) {
      const settled = pending;
      pending = void 0;
      settled?.resolve(result);
    }
    function heading(show) {
      pending ??= {
        show,
        ...createPending()
      };
      return pending.promise;
    }
    function toggle(show = !state.value) {
      if (state.value === show) {
        if (status.value === (show ? "opening" : "closing")) return heading(show);
        return Promise.resolve(show ? "already-opened" : "already-closed");
      }
      resolveToggle("toggled-again");
      const promise = heading(show);
      isOpen.value = show;
      return promise;
    }
    return {
      isOpen,
      reportClosed,
      toggle,
      status: readonly(status)
    };
  }
  var modalComponentProps = { modelValue: {
    type: Boolean,
    default: void 0
  } };
  var vueFinalDialogProps = {
    ...modalComponentProps,
    /**
    * @description An uniq name for the open/close a dialog via vfm.open/vfm.close APIs.
    * @default `undefined`
    */
    modalId: {
      type: [
        String,
        Number,
        Symbol
      ],
      default: void 0
    },
    /**
    * @description Open the dialog with `showModal()`, or with `show()` when `false`.
    * @default `true`
    */
    modal: {
      type: Boolean,
      default: true
    },
    /**
    * @description The native `closedby` attribute: which user actions close the dialog.
    * @default `undefined`
    */
    closedby: {
      type: String,
      default: void 0
    },
    /**
    * @description Lock the scroll of the page while the dialog is open.
    * @default `false`
    */
    lockScroll: {
      type: Boolean,
      default: false
    }
  };
  var vueFinalModalProps = {
    /**
    * @description Set `null | false` to disable teleport.
    * @default `'body'`
    * @example
    * ```js
    * teleportTo: '#modals'
    * ```
    */
    teleportTo: {
      type: [
        String,
        null,
        Boolean,
        Object
      ],
      default: "body"
    },
    /**
    * @description An uniq name for the open/close a modal via vfm.open/vfm.close APIs.
    * @default `undefined`
    * @example Symbol: `Symbol('MyModal')`
    * @example String: `'AUniqString'`
    * @example Number: `300`
    */
    modalId: {
      type: [
        String,
        Number,
        Symbol
      ],
      default: void 0
    },
    /**
    * @description Display the modal or not.
    * @default `undefined`
    * @example
    * ```js
    * const showModal = ref(false)
    * v-model="showModal"
    * ```
    */
    modelValue: {
      type: Boolean,
      default: void 0
    },
    /**
    * @description Render the modal via `if` or `show`.
    * @default `'if'`
    * @example
    * ```js
    * displayDirective: 'if'
    * ```
    * @example
    * ```js
    * displayDirective: 'show'
    * ```
    */
    displayDirective: {
      type: String,
      default: "if",
      validator: (prop) => [
        "if",
        "show",
        "visible"
      ].includes(prop)
    },
    /**
    * @description Hide the overlay or not.
    * @default `undefined`
    * @example
    * ```js
    * hideOverlay="true"
    * ```
    */
    hideOverlay: {
      type: Boolean,
      default: void 0
    },
    /**
    * @description Customize the overlay behavior.
    */
    overlayBehavior: {
      type: String,
      default: "auto",
      validator: (prop) => ["auto", "persist"].includes(prop)
    },
    /**
    * @description Customize the overlay transition.
    * @default `undefined`
    */
    overlayTransition: {
      type: [String, Object],
      default: void 0
    },
    /**
    * @description Customize the content transition.
    * @default `undefined`
    */
    contentTransition: {
      type: [String, Object],
      default: void 0
    },
    /**
    * @description Bind class to vfm__overlay.
    * @default `undefined`
    */
    overlayClass: {
      type: void 0,
      default: void 0
    },
    /**
    * @description Bind class to vfm__content.
    * @default `undefined`
    */
    contentClass: {
      type: void 0,
      default: void 0
    },
    /**
    * @description Bind style to vfm__overlay.
    * @default `undefined`
    */
    overlayStyle: {
      type: [
        String,
        Object,
        Array
      ],
      default: void 0
    },
    /**
    * @description Bind style to vfm__content.
    * @default `undefined`
    */
    contentStyle: {
      type: [
        String,
        Object,
        Array
      ],
      default: void 0
    },
    /**
    * @description Is it allow to close the modal by clicking the overlay.
    * @default `true`
    */
    clickToClose: {
      type: Boolean,
      default: true
    },
    /**
    * @description Is it allow to close the modal by keypress `esc`.
    * @default `true`
    */
    escToClose: {
      type: Boolean,
      default: true
    },
    /**
    * @description Is it allow to click outside of the vfm__content when the modal is opened
    * @default `'non-interactive'`
    */
    background: {
      type: String,
      default: "non-interactive",
      validator: (prop) => ["interactive", "non-interactive"].includes(prop)
    },
    /**
    * @description
    * - Set `false` to disable the focusTrap.
    * - Options are merged over `{ allowOutsideClick: true, escapeDeactivates: false }`.
    * - Checkout the createOptions type here https://github.com/focus-trap/focus-trap for more.
    * @default `{}`
    */
    focusTrap: {
      type: [Boolean, Object],
      default: () => ({})
    },
    /**
    * @description Lock body scroll or not when the modal is opened.
    * @default `true`
    */
    lockScroll: {
      type: Boolean,
      default: true
    },
    /**
    * @description Creates a padding-right when scroll is locked to prevent the page from jumping
    * @default `true`
    */
    reserveScrollBarGap: {
      type: Boolean,
      default: true
    },
    /**
    * @description Define how to increase the zIndex when there are nested modals
    * @default `({ index }) => 1000 + 2 * index`
    */
    zIndexFn: {
      type: Function,
      default: ({ index }) => 1e3 + 2 * index
    },
    /**
    * @description The direction of swiping to close the modal
    * @default `none`
    * @example
    * Set swipeToClose="none" to disable swiping to close
    * ```js
    * swipeToClose="none"
    * ```
    */
    swipeToClose: {
      type: String,
      default: "none",
      validator: (prop) => [
        "none",
        "up",
        "right",
        "down",
        "left"
      ].includes(prop)
    },
    /**
    * @description Threshold for swipe to close
    * @default `0`
    */
    threshold: {
      type: Number,
      default: 0
    },
    /**
    * @description If set `:showSwipeBanner="true"`, only allow clicking `swipe-banner` slot to swipe to close
    * @default `undefined`
    * @example
    * ```js
    * swipeToClose="right"
    * :showSwipeBanner="true"
    * ```
    * ```html
    * <VueFinalModal
    *   ...
    *   swipeToClose="right"
    *   :showSwipeBanner="true"
    * >
    *   <template #swipe-banner>
    *     <div style="position: absolute; height: 100%; top: 0; left: 0; width: 10px;" />
    *   </template>
    *   ...modal content
    * </VueFinalModal>
    * ```
    */
    showSwipeBanner: {
      type: Boolean,
      default: void 0
    },
    /**
    * @description When set `:preventNavigationGestures="true"`, there will be two invisible bars for prevent navigation gestures including swiping back/forward on mobile webkit. For example: Safari mobile.
    * @default `undefined`
    * @example
    * Set preventNavigationGestures="true" to prevent Safari navigation gestures including swiping back/forward.
    * ```js
    * :preventNavigationGestures="true"
    * ```
    */
    preventNavigationGestures: {
      type: Boolean,
      default: void 0
    }
  };
  var vVisible = {
    beforeMount(el, { value }, { transition }) {
      el._vov = el.style.visibility === "hidden" ? "" : el.style.visibility;
      if (transition && value) transition.beforeEnter(el);
      else setVisibility(el, value);
    },
    mounted(el, { value }, { transition }) {
      if (transition && value) transition.enter(el);
    },
    updated(el, { value, oldValue }, { transition }) {
      if (!value === !oldValue) return;
      if (transition) if (value) {
        transition.beforeEnter(el);
        setVisibility(el, true);
        transition.enter(el);
      } else transition.leave(el, () => {
        setVisibility(el, false);
      });
      else setVisibility(el, value);
    },
    beforeUnmount(el, { value }) {
      setVisibility(el, value);
    }
  };
  function setVisibility(el, value) {
    el.style.visibility = value ? el._vov : "hidden";
  }
  var VfmLayer = defineComponent({
    name: "VfmLayer",
    inheritAttrs: false,
    props: {
      shown: {
        type: Boolean,
        required: true
      },
      keepLayout: {
        type: Boolean,
        default: false
      }
    },
    setup(props, { attrs, slots, expose }) {
      const el = ref();
      expose({ el });
      return () => withDirectives(h("div", {
        ...attrs,
        ref: el
      }, slots.default?.()), [[props.keepLayout ? vVisible : vShow, props.shown]]);
    }
  });
  function useLockScroll(props, options) {
    const { rootEl, modelValueLocal } = options;
    let held = [];
    watch(() => props.lockScroll, (lock) => lock ? disable() : enable());
    onBeforeUnmount(enable);
    function disable() {
      if (held.length || !props.lockScroll || !modelValueLocal.value) return;
      held = [document.body, ...scrollContainers(rootEl.value)];
      held.forEach((el) => lockScroll(el, { reserveScrollBarGap: props.reserveScrollBarGap }));
    }
    function enable() {
      held.forEach((el) => unlockScroll(el));
      held = [];
    }
    return {
      enableScroll: enable,
      disableScroll: disable
    };
  }
  function scrollContainers(el) {
    const containers = [];
    for (let parent = el?.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
      const { overflowX, overflowY } = getComputedStyle(parent);
      if (isScrollLocked(parent) || [overflowX, overflowY].some((overflow) => overflow === "auto" || overflow === "scroll")) containers.push(parent);
    }
    return containers;
  }
  function useSwipeable(el, { threshold = 0, onSwipeStart, onSwipe, onSwipeEnd }) {
    const coordsStart = reactive({
      x: 0,
      y: 0
    });
    const coordsEnd = reactive({
      x: 0,
      y: 0
    });
    const lengthX = computed(() => coordsStart.x - coordsEnd.x);
    const lengthY = computed(() => coordsStart.y - coordsEnd.y);
    const { max, abs } = Math;
    const isThresholdExceeded = computed(() => max(abs(lengthX.value), abs(lengthY.value)) >= threshold);
    const isSwiping = ref(false);
    const direction = computed(() => {
      if (!isThresholdExceeded.value) return "none";
      if (abs(lengthX.value) > abs(lengthY.value)) return lengthX.value > 0 ? "left" : "right";
      return lengthY.value > 0 ? "up" : "down";
    });
    const listenerOptions = { passive: true };
    let stopMoveListeners = [];
    function pointerStart(e) {
      const { x, y } = getPosition(e);
      Object.assign(coordsStart, {
        x,
        y
      });
      Object.assign(coordsEnd, {
        x,
        y
      });
      onSwipeStart?.(e);
      stopMoveListeners.forEach((stop2) => stop2());
      stopMoveListeners = [
        useEventListener(window, "mousemove", pointerMove, listenerOptions),
        useEventListener(window, "touchmove", pointerMove, listenerOptions),
        useEventListener(window, "mouseup", pointerEnd, listenerOptions),
        useEventListener(window, "touchend", pointerEnd, listenerOptions),
        useEventListener(window, "touchcancel", pointerEnd, listenerOptions)
      ];
    }
    function pointerMove(e) {
      Object.assign(coordsEnd, getPosition(e));
      if (isThresholdExceeded.value) isSwiping.value = true;
      if (isSwiping.value) onSwipe?.(e);
    }
    function pointerEnd(e) {
      if (isSwiping.value) onSwipeEnd?.(e, direction.value);
      isSwiping.value = false;
      stopMoveListeners.forEach((stop2) => stop2());
    }
    useEventListener(el, "mousedown", pointerStart, listenerOptions);
    useEventListener(el, "touchstart", pointerStart, listenerOptions);
    return {
      isSwiping,
      direction,
      lengthX,
      lengthY
    };
  }
  function getPosition(e) {
    const { clientX: x, clientY: y } = e instanceof MouseEvent ? e : e.targetTouches[0];
    return {
      x,
      y
    };
  }
  var OFFSET_SIGN = {
    up: 1,
    down: -1,
    left: 1,
    right: -1,
    none: 0
  };
  function hasSelectionIn(el) {
    const selection = window.getSelection();
    if (!el || !selection || selection.isCollapsed) return false;
    for (let i = 0; i < selection.rangeCount; i++) {
      const range = selection.getRangeAt(i);
      if (range.intersectsNode(el) && range.toString().trim()) return true;
    }
    return false;
  }
  function useSwipeToClose(props, options) {
    const { vfmContentEl, swipeBannerEl, modelValueLocal } = options;
    const LIMIT_DISTANCE = 0.1;
    const LIMIT_SPEED = 300;
    const swipeEl = computed(() => {
      if (props.swipeToClose === "none") return void 0;
      return props.showSwipeBanner ? swipeBannerEl.value : vfmContentEl.value;
    });
    const vertical = computed(() => props.swipeToClose === "up" || props.swipeToClose === "down");
    const offset = ref(0);
    const isSelecting = ref(false);
    let stopSelectionChange = noop2;
    let shouldCloseModal = true;
    let swipeStart = 0;
    let allowSwipe = false;
    const { lengthX, lengthY, direction, isSwiping } = useSwipeable(swipeEl, {
      threshold: props.threshold,
      onSwipeStart(e) {
        stopSelectionChange = useEventListener(document, "selectionchange", () => {
          isSelecting.value = hasSelectionIn(vfmContentEl.value);
        });
        swipeStart = Date.now();
        allowSwipe = canSwipe(e.target);
      },
      onSwipe() {
        if (!allowSwipe || isSelecting.value || direction.value !== props.swipeToClose) return;
        offset.value = OFFSET_SIGN[direction.value] * (clamp2(swipedLength(), 0, swipeElSize()) - (props.threshold || 0));
      },
      onSwipeEnd(_e, endDirection) {
        stopSelectionChange();
        if (isSelecting.value) {
          isSelecting.value = false;
          return;
        }
        const validDistance = swipedLength() > LIMIT_DISTANCE * swipeElSize();
        const validSpeed = Date.now() - swipeStart <= LIMIT_SPEED;
        if (shouldCloseModal && allowSwipe && endDirection === props.swipeToClose && (validDistance || validSpeed)) {
          modelValueLocal.value = false;
          return;
        }
        offset.value = 0;
      }
    });
    function swipedLength() {
      return Math.abs(vertical.value ? lengthY.value : lengthX.value);
    }
    function swipeElSize() {
      return (vertical.value ? swipeEl.value?.offsetHeight : swipeEl.value?.offsetWidth) || 0;
    }
    const bindSwipe = computed(() => {
      if (props.swipeToClose === "none") return;
      return {
        class: { "vfm-bounce-back": !isSwiping.value },
        style: { transform: `${vertical.value ? "translateY" : "translateX"}(${-offset.value}px)` }
      };
    });
    watch(isSelecting, (val) => {
      if (val) offset.value = 0;
    });
    watch(modelValueLocal, (val) => {
      if (val) offset.value = 0;
    });
    watch(offset, (newValue, oldValue) => {
      shouldCloseModal = OFFSET_SIGN[props.swipeToClose ?? "none"] * (newValue - oldValue) > 0;
    });
    function onTouchStartSwipeBanner(e) {
      if (props.preventNavigationGestures) e.preventDefault();
    }
    function canSwipe(target) {
      const el = target;
      if (!el?.tagName || ["INPUT", "TEXTAREA"].includes(el.tagName)) return false;
      if (!scrolledToEdge(el)) return false;
      return el === swipeEl.value || canSwipe(el.parentElement);
    }
    function scrolledToEdge(el) {
      switch (props.swipeToClose) {
        case "up":
          return el.scrollTop + el.clientHeight === el.scrollHeight;
        case "left":
          return el.scrollLeft + el.clientWidth === el.scrollWidth;
        case "down":
          return el.scrollTop === 0;
        case "right":
          return el.scrollLeft === 0;
        default:
          return false;
      }
    }
    return {
      bindSwipe,
      onTouchStartSwipeBanner
    };
  }
  function useToClose(props, emit, options) {
    const { vfmRootEl, vfmContentEl, visible, modelValueLocal } = options;
    let lastMousedownEl = null;
    function onEsc(e) {
      if (vfmRootEl.value?.closest("dialog")) e.preventDefault();
      if (visible.value && props.escToClose) modelValueLocal.value = false;
    }
    function onMousedown(e) {
      lastMousedownEl = e.target;
    }
    function onMouseupRoot() {
      if (lastMousedownEl !== vfmRootEl.value) return;
      if (props.clickToClose) modelValueLocal.value = false;
      else {
        vfmContentEl.value?.focus();
        emit("clickOutside");
      }
    }
    return {
      onEsc,
      onMouseupRoot,
      onMousedown
    };
  }
  function useTransition(props, options) {
    const { hydrating = false, onOpening, onOpen, onClosed } = options;
    const phase = ref("closed");
    const visible = computed(() => phase.value !== "closed");
    const leaving = computed(() => phase.value === "closing");
    const contentVisible = ref(false);
    const overlayVisible = ref(true);
    const overlayShown = computed(() => contentVisible.value && overlayVisible.value);
    const appear = ref(!(hydrating && props.modelValue));
    const contentTransition = computed(() => mergeTransition(props.contentTransition, appear.value));
    const overlayTransition = computed(() => mergeTransition(props.overlayTransition, appear.value));
    const running = /* @__PURE__ */ new Set();
    let advanceId = 0;
    function layerListeners(layer) {
      return {
        beforeEnter() {
          if (phase.value === "opening") running.add(layer);
        },
        afterEnter() {
          if (phase.value === "opening") ended(layer);
        },
        /** A layer hidden while it enters, such as the overlay of a modal covered by one opened on top, ends here instead of afterEnter. */
        enterCancelled() {
          if (phase.value === "opening") ended(layer);
        },
        beforeLeave() {
          if (phase.value === "closing") running.add(layer);
        },
        afterLeave() {
          if (phase.value === "closing") ended(layer);
        }
      };
    }
    const contentListeners = layerListeners("content");
    const overlayListeners = layerListeners("overlay");
    function ended(layer) {
      running.delete(layer);
      if (running.size === 0) settle();
    }
    function settle() {
      if (phase.value === "opening") phase.value = "open";
      else if (phase.value === "closing") phase.value = "closed";
    }
    async function advance(next) {
      phase.value = next;
      running.clear();
      const id = ++advanceId;
      contentVisible.value = next === "opening";
      await nextTick();
      appear.value = true;
      if (id === advanceId && running.size === 0) settle();
    }
    let openingRunFor = -1;
    function runOpening(id) {
      if (openingRunFor === id) return;
      openingRunFor = id;
      onOpening?.();
    }
    watch(phase, (value) => {
      if (value === "opening") {
        const id = advanceId;
        nextTick(() => {
          if (id === advanceId) runOpening(id);
        });
      } else if (value === "open") {
        runOpening(advanceId);
        onOpen?.();
      } else if (value === "closed") onClosed?.();
    });
    return {
      visible,
      leaving,
      contentVisible,
      contentListeners,
      contentTransition,
      overlayVisible,
      overlayShown,
      overlayListeners,
      overlayTransition,
      enter: () => advance("opening"),
      leave: () => advance("closing")
    };
  }
  function mergeTransition(transition, appear) {
    if (typeof transition === "string") return {
      name: transition,
      appear
    };
    return {
      appear,
      ...transition
    };
  }
  function useZIndex(props, context) {
    const { visible, modalExposed, openedModals } = context;
    const index = computed(() => openedModals.indexOf(modalExposed));
    return { zIndex: computed(() => visible.value ? props.zIndexFn?.({ index: Math.max(index.value, 0) }) : void 0) };
  }
  var _sfc_main$1 = /* @__PURE__ */ defineComponent({
    inheritAttrs: false,
    __name: "VueFinalModal",
    props: vueFinalModalProps,
    emits: [
      "update:modelValue",
      "beforeOpen",
      "opened",
      "beforeClose",
      "closed",
      "clickOutside",
      "_opened",
      "_closed",
      "_stopped",
      "_status"
    ],
    setup(__props, { emit: __emit }) {
      const props = __props;
      const emit = __emit;
      const attrs = useAttrs();
      const vfm = useVfm();
      const request = useVfmRequest(vfm);
      const { modals } = vfm;
      const { openedModals, openedModalOverlays } = request ?? vfm;
      const vfmRootEl = ref();
      const coveringDialog = shallowRef();
      const teleportTarget = computed(() => props.teleportTo && (coveringDialog.value ?? props.teleportTo));
      const contentLayer = ref();
      const vfmContentEl = computed(() => contentLayer.value?.el);
      const { focus, blur } = useFocusTrap$1(props, { focusEl: vfmRootEl });
      let transitionEnded = noop2;
      const { isOpen: modelValueLocal, status, toggle } = createModalLifecycle(props, emit, {
        open,
        close
      });
      const { disableScroll, enableScroll } = useLockScroll(props, {
        rootEl: vfmRootEl,
        modelValueLocal
      });
      const { visible, leaving, contentVisible, contentListeners, contentTransition, overlayVisible, overlayShown, overlayListeners, overlayTransition, enter, leave } = useTransition(props, {
        /** Hydration points the vnode at the server-rendered node, still in the page, before setup; a vnode mounted again on the client still points at its old, detached node. */
        hydrating: !!getCurrentInstance()?.vnode.el?.isConnected,
        onOpening,
        onOpen,
        onClosed
      });
      const { modalExposed } = useInternalExposed(props, {
        overlayVisible,
        status,
        toggle
      });
      const { zIndex } = useZIndex(props, {
        visible,
        modalExposed,
        openedModals
      });
      const { onEsc, onMouseupRoot, onMousedown } = useToClose(props, emit, {
        vfmRootEl,
        vfmContentEl,
        visible,
        modelValueLocal
      });
      const swipeBannerEl = ref();
      const { bindSwipe, onTouchStartSwipeBanner } = useSwipeToClose(props, {
        vfmContentEl,
        swipeBannerEl,
        modelValueLocal
      });
      if (props.modelValue) modelValueLocal.value = true;
      onMounted(() => {
        arrayMoveItemToLast(modals, modalExposed);
      });
      onBeforeUnmount(() => {
        arrayRemoveItem(modals, modalExposed);
        arrayRemoveItem(openedModals, modalExposed);
        arrayRemoveItem(openedModalOverlays, modalExposed);
        blur();
        openLastOverlay();
      });
      function onOpening() {
        disableScroll();
        focus();
      }
      function onOpen() {
        transitionEnded();
      }
      function onClosed() {
        arrayRemoveItem(openedModals, modalExposed);
        enableScroll();
        transitionEnded();
      }
      function open(done) {
        transitionEnded = done;
        coveringDialog.value = vfm._dialogs.at(-1);
        arrayMoveItemToLast(openedModals, modalExposed);
        arrayMoveItemToLast(openedModalOverlays, modalExposed);
        overlayVisible.value = true;
        openLastOverlay();
        enter();
      }
      function close(done) {
        transitionEnded = done;
        arrayRemoveItem(openedModalOverlays, modalExposed);
        openLastOverlay();
        blur();
        leave();
      }
      function closeFromSlot() {
        modelValueLocal.value = false;
      }
      function SwipeBanners() {
        return [h("div", {
          class: "vfm-swipe-banner-back",
          onTouchstart: (e) => props.swipeToClose === "left" && e.preventDefault()
        }), h("div", {
          class: "vfm-swipe-banner-forward",
          onTouchstart: (e) => props.swipeToClose === "right" && e.preventDefault()
        })];
      }
      async function openLastOverlay() {
        await nextTick();
        const autoOverlays = openedModalOverlays.filter((modal) => modal.value.overlayBehavior.value === "auto" && !modal.value.hideOverlay.value);
        autoOverlays.forEach((modal, index) => {
          modal.value.overlayVisible.value = index === autoOverlays.length - 1;
        });
      }
      return (_ctx, _cache) => {
        return openBlock(), createElementBlock(Fragment, null, [createCommentVNode(" The server renderer drops a Teleport without `to` even when it is disabled, so a disabled one still gets a target. "), (openBlock(), createBlock(Teleport, {
          to: teleportTarget.value || "body",
          disabled: !teleportTarget.value
        }, [_ctx.displayDirective !== "if" || unref(visible) ? withDirectives((openBlock(), createElementBlock("div", mergeProps({ key: 0 }, unref(attrs), {
          ref_key: "vfmRootEl",
          ref: vfmRootEl,
          class: ["vfm vfm--fixed vfm--inset", { "vfm--prevent-none": _ctx.background === "interactive" || unref(leaving) }],
          style: { zIndex: unref(zIndex) },
          role: "dialog",
          "aria-modal": "true",
          onKeydown: _cache[1] || (_cache[1] = withKeys((...args) => unref(onEsc) && unref(onEsc)(...args), ["esc"])),
          onMouseup: _cache[2] || (_cache[2] = withModifiers((...args) => unref(onMouseupRoot) && unref(onMouseupRoot)(...args), ["self"])),
          onMousedown: _cache[3] || (_cache[3] = withModifiers((...args) => unref(onMousedown) && unref(onMousedown)(...args), ["self"]))
        }), [!_ctx.hideOverlay ? (openBlock(), createBlock(Transition, mergeProps({ key: 0 }, unref(overlayTransition), toHandlers(unref(overlayListeners))), {
          default: withCtx(() => [createVNode(unref(VfmLayer), {
            shown: unref(overlayShown),
            "keep-layout": _ctx.displayDirective === "visible",
            class: normalizeClass(["vfm__overlay vfm--overlay vfm--absolute vfm--inset vfm--prevent-none", _ctx.overlayClass]),
            style: normalizeStyle(_ctx.overlayStyle),
            "aria-hidden": "true"
          }, null, 8, [
            "shown",
            "keep-layout",
            "class",
            "style"
          ])]),
          _: 1
        }, 16)) : createCommentVNode("v-if", true), createVNode(Transition, mergeProps(unref(contentTransition), toHandlers(unref(contentListeners))), {
          default: withCtx(() => [createVNode(unref(VfmLayer), mergeProps({
            ref_key: "contentLayer",
            ref: contentLayer,
            shown: unref(contentVisible),
            "keep-layout": _ctx.displayDirective === "visible",
            class: ["vfm__content vfm--outline-none", [_ctx.contentClass, { "vfm--prevent-auto": _ctx.background === "interactive" && !unref(leaving) }]],
            style: _ctx.contentStyle,
            tabindex: "0"
          }, unref(bindSwipe), { onMousedown: unref(onMousedown) }), {
            default: withCtx(() => [renderSlot(_ctx.$slots, "default", { close: closeFromSlot }), _ctx.showSwipeBanner || _ctx.preventNavigationGestures ? (openBlock(), createElementBlock("div", {
              key: 0,
              ref_key: "swipeBannerEl",
              ref: swipeBannerEl,
              class: "vfm-swipe-banner-container",
              onTouchstart: _cache[0] || (_cache[0] = (...args) => unref(onTouchStartSwipeBanner) && unref(onTouchStartSwipeBanner)(...args))
            }, [_ctx.showSwipeBanner ? renderSlot(_ctx.$slots, "swipe-banner", { key: 0 }, () => [createVNode(SwipeBanners)]) : (openBlock(), createBlock(SwipeBanners, { key: 1 }))], 544)) : createCommentVNode("v-if", true)]),
            _: 3
          }, 16, [
            "shown",
            "keep-layout",
            "class",
            "style",
            "onMousedown"
          ])]),
          _: 3
        }, 16)], 16)), [[vShow, _ctx.displayDirective !== "show" || unref(visible)], [unref(vVisible), _ctx.displayDirective !== "visible" || unref(visible)]]) : createCommentVNode("v-if", true)], 8, ["to", "disabled"]))], 2112);
      };
    }
  });
  var UseModal = defineComponent({
    name: "UseModal",
    props: {
      template: {
        type: Object,
        required: true
      },
      modelValue: {
        type: Boolean,
        required: true
      },
      onOpened: {
        type: Function,
        required: true
      },
      onClosed: {
        type: Function,
        required: true
      },
      onStopped: {
        type: Function,
        required: true
      },
      onStatus: {
        type: Function,
        required: true
      }
    },
    emits: ["update:modelValue"],
    setup(props, { emit }) {
      const vNodeFn = templateToVNodeFn(() => {
        const { component, slots } = props.template;
        const bound = mergeTemplateAttrs(props.template);
        return {
          component,
          slots,
          attrs: {
            ...bound,
            "modelValue": props.modelValue,
            "onUpdate:modelValue": (value) => {
              emit("update:modelValue", value);
              bound["onUpdate:modelValue"]?.(value);
            },
            "on_opened": props.onOpened,
            "on_closed": props.onClosed,
            "on_stopped": props.onStopped,
            "on_status": props.onStatus
          }
        };
      });
      onMounted(() => {
        if (!props.modelValue) props.onClosed();
      });
      return () => vNodeFn();
    }
  });

  // js/modal/entry.js
  BX.namespace("BelvebModal");
  BX.BelvebModal.install = function(app) {
    app.use(createVfm());
    app.component("vue-final-modal", _sfc_main$1);
  };
})();
/*! Bundled license information:

tabbable/dist/index.esm.js:
  (*!
  * tabbable 6.5.1
  * @license MIT, https://github.com/focus-trap/tabbable/blob/master/LICENSE
  *)

focus-trap/dist/focus-trap.esm.js:
  (*!
  * focus-trap 8.2.4
  * @license MIT, https://github.com/focus-trap/focus-trap/blob/master/LICENSE
  *)
*/
