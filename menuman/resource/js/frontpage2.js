(function(window, $){
    "use strict";

    var fp2 = null;

    window.fp2OpenCart = function(event){
        if(event){
            event.preventDefault();
            event.stopPropagation();
        }
        if(window.frontpage2 && typeof window.frontpage2.openCart === "function"){
            window.frontpage2.openCart();
        }
        return false;
    };

    window.fp2CloseCart = function(event){
        if(event){
            event.preventDefault();
            event.stopPropagation();
        }
        if(window.frontpage2 && typeof window.frontpage2.closeCart === "function"){
            window.frontpage2.closeCart();
        }
        return false;
    };

    window.p2OpenCart = window.fp2OpenCart;
    window.p2CloseCart = window.fp2CloseCart;

    function escapeHtml(value){
        return String(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function toothToneLabel(tone){
        if(tone === "rose"){
            return "Rose Gold";
        }
        if(tone === "white"){
            return "White Gold";
        }
        return "Yellow Gold";
    }

    function toothTonePalette(tone){
        if(tone === "rose"){
            return { stroke: "#efc3bc" };
        }
        if(tone === "white"){
            return { stroke: "#f6f7f9" };
        }
        return { stroke: "#f4d77f" };
    }

    function toothToneGradient(node, tone){
        var $wrap = $(node).closest("[data-fp2-tone-wrap]");
        if(tone === "rose"){
            return $wrap.attr("data-fp2-grad-rose") || "";
        }
        if(tone === "white"){
            return $wrap.attr("data-fp2-grad-white") || "";
        }
        return $wrap.attr("data-fp2-grad-yellow") || "";
    }

    function bindModalButtons(scope){
        var $scope = scope ? $(scope) : $(document);
        $scope.find("[data-fp2-add]").off("click.fp2add").on("click.fp2add", function(){
            fp2.addToCart(this);
        });
        $scope.find("[data-fp2-tooth-code]").off("click.fp2tooth").on("click.fp2tooth", function(event){
            event.preventDefault();
            event.stopPropagation();
            fp2.toggleTooth(this);
        });
        $scope.find("[data-fp2-tooth-tone]").off("click.fp2toothtone").on("click.fp2toothtone", function(event){
            event.preventDefault();
            event.stopPropagation();
            fp2.setToothTone($(this).attr("data-fp2-tooth-tone"));
        });
    }

    function bindCartButtons(){
        $(document)
            .off("click.fp2carttoggle", "[data-fp2-cart-toggle]")
            .on("click.fp2carttoggle", "[data-fp2-cart-toggle]", function(event){
                event.preventDefault();
                event.stopPropagation();
                fp2.openCart();
            });

        $(document)
            .off("click.fp2cartclose", "[data-fp2-cart-close]")
            .on("click.fp2cartclose", "[data-fp2-cart-close]", function(event){
                event.preventDefault();
                event.stopPropagation();
                fp2.closeCart();
            });
    }

    $(document).ready(function(){
        fp2 = new TableAction("frontpage2", "menuman", "frontpage2", new Array());
        document.documentElement.style.overflow = "";
        document.body.style.overflow = "";
        document.body.classList.remove("fp2-cart-open");
        document.body.classList.remove("fp2-modal-open");
        fp2.modal = document.getElementById("fp2-modal");
        fp2.modalBody = fp2.modal ? fp2.modal.querySelector("[data-modal-body]") : null;
        fp2.closeButton = fp2.modal ? fp2.modal.querySelector("[data-modal-close]") : null;
        fp2.cart = document.getElementById("fp2-cart");
        fp2.cartBody = fp2.cart ? fp2.cart.querySelector("[data-fp2-cart-body]") : null;
        fp2.cartCount = document.querySelector("[data-fp2-cart-count]");
        fp2.cartTotal = document.querySelector("[data-fp2-cart-total]");
        fp2.cartToggle = document.querySelector("[data-fp2-cart-toggle]");
        fp2.cartClose = fp2.cart ? fp2.cart.querySelector("[data-fp2-cart-close]") : null;
        fp2.checkout = document.getElementById("fp2-checkout");
        fp2.checkoutName = fp2.checkout ? fp2.checkout.querySelector("[data-fp2-checkout-name]") : null;
        fp2.checkoutPhone = fp2.checkout ? fp2.checkout.querySelector("[data-fp2-checkout-phone]") : null;
        fp2.cartState = window.FP2_INITIAL_CART || { count: 0, total: "0", items: [], checkout_url: "" };
        fp2.selectedToothCodes = [];
        fp2.selectedToothTone = "yellow";
        fp2.selectedPaymentMethod = "";

        fp2.closeModal = function(){
            if(!this.modal){
                return;
            }
            this.modal.setAttribute("hidden", "hidden");
            if(this.modalBody){
                this.modalBody.innerHTML = "";
            }
            document.body.classList.remove("fp2-modal-open");
        };

        fp2.openModal = function(sourceId){
            if(!this.modal || !this.modalBody){
                return;
            }
            var source = document.getElementById(sourceId);
            if(!source){
                return;
            }
            this.modalBody.innerHTML = source.innerHTML;
            this.selectedToothCodes = [];
            this.selectedToothTone = "yellow";
            bindModalButtons(this.modalBody);
            this.modal.removeAttribute("hidden");
            document.body.classList.add("fp2-modal-open");
            this.renderToothSelection();
        };

        fp2.renderToothSelection = function(){
            if(!this.modalBody){
                return;
            }
            var lookup = {};
            this.selectedToothCodes.forEach(function(code){
                lookup[code] = true;
            });

            $(this.modalBody).find("[data-fp2-tooth-code]").each(function(){
                var code = String($(this).attr("data-fp2-tooth-code") || "").toUpperCase();
                $(this).toggleClass("is-active", !!lookup[code]);
            });

            $(this.modalBody).find(".stl-grillz-tooth").each(function(){
                var code = String($(this).attr("data-fp2-tooth-code") || "").toUpperCase();
                var active = !!lookup[code];
                var palette = toothTonePalette(fp2.selectedToothTone);
                var gradientId = toothToneGradient(this, fp2.selectedToothTone);
                this.classList.remove("fp2-tone-yellow", "fp2-tone-rose", "fp2-tone-white", "is-active", "on");
                this.classList.add("fp2-tone-" + fp2.selectedToothTone);
                if(active){
                    this.classList.add("is-active", "on");
                }
                if(active){
                    this.setAttribute("fill", gradientId !== "" ? "url(#" + gradientId + ")" : "#f5efe2");
                    this.setAttribute("stroke", palette.stroke);
                }else{
                    this.removeAttribute("fill");
                    this.removeAttribute("stroke");
                }
            });

            $(this.modalBody).find("[data-fp2-tone-wrap]").removeClass("stl-theme-yellow stl-theme-rose stl-theme-white").addClass("stl-theme-" + this.selectedToothTone);
            $(this.modalBody).find("[data-fp2-tooth-tone]").removeClass("is-active").each(function(){
                $(this).toggleClass("is-active", $(this).attr("data-fp2-tooth-tone") === fp2.selectedToothTone);
            });

            var text = this.selectedToothCodes.length > 0 ? this.selectedToothCodes.join(", ") : "none";
            $(this.modalBody).find("[data-fp2-tooth-selected]").text("Selected: " + text);
        };

        fp2.toggleTooth = function(node){
            var code = String($(node).attr("data-fp2-tooth-code") || "").toUpperCase();
            if(code === ""){
                return;
            }
            var index = this.selectedToothCodes.indexOf(code);
            if(index === -1){
                this.selectedToothCodes.push(code);
            }else{
                this.selectedToothCodes.splice(index, 1);
            }
            this.selectedToothCodes.sort();
            this.renderToothSelection();
        };

        fp2.setToothTone = function(tone){
            if($.inArray(tone, ["yellow", "rose", "white"]) === -1){
                tone = "yellow";
            }
            this.selectedToothTone = tone;
            this.renderToothSelection();
        };

        fp2.openCart = function(){
            if(!this.cart){
                return;
            }
            this.renderCart();
            this.cart.removeAttribute("hidden");
            this.cart.style.display = "block";
            document.body.classList.add("fp2-cart-open");
        };

        fp2.closeCart = function(){
            if(!this.cart){
                return;
            }
            this.cart.setAttribute("hidden", "hidden");
            this.cart.style.display = "none";
            document.body.classList.remove("fp2-cart-open");
        };

        fp2.openCheckout = function(){
            if(!this.checkout){
                return;
            }
            this.closeCart();
            this.checkout.removeAttribute("hidden");
            this.checkout.style.display = "block";
            document.body.classList.add("fp2-cart-open");
            var firstMethod = this.checkout.querySelector("[data-fp2-payment-method]");
            if(firstMethod && this.selectedPaymentMethod === ""){
                this.selectedPaymentMethod = firstMethod.getAttribute("data-fp2-payment-method") || "";
            }
            this.renderCheckoutSelection();
        };

        fp2.closeCheckout = function(){
            if(!this.checkout){
                return;
            }
            this.checkout.setAttribute("hidden", "hidden");
            this.checkout.style.display = "none";
            document.body.classList.remove("fp2-cart-open");
        };

        fp2.renderCheckoutSelection = function(){
            if(!this.checkout){
                return;
            }
            $(this.checkout).find("[data-fp2-payment-method]").each(function(){
                $(this).toggleClass("is-active", ($(this).attr("data-fp2-payment-method") || "") === fp2.selectedPaymentMethod);
            });
        };

        fp2.renderCart = function(){
            if(!this.cartBody){
                return;
            }

            if(this.cartCount){
                this.cartCount.textContent = String(this.cartState.count || 0);
            }
            if(this.cartTotal){
                this.cartTotal.textContent = this.cartState.total || "0";
            }

            if(!this.cartState.items || this.cartState.items.length < 1){
                this.cartBody.innerHTML = "<div class='fp2-cart__empty'>Your cart is empty.</div>";
                return;
            }

            var html = this.cartState.items.map(function(item){
                var variant = item.variant_name ? "<div class='fp2-cart__item-variant'>" + escapeHtml(item.variant_name) + "</div>" : "";
                var description = item.description ? "<div class='fp2-cart__item-note'>" + escapeHtml(item.description) + "</div>" : "";
                return "" +
                    "<div class='fp2-cart__item'>" +
                        "<div class='fp2-cart__item-copy'>" +
                            "<div class='fp2-cart__item-name'>" + escapeHtml(item.name) + "</div>" +
                            variant +
                            description +
                            "<div class='fp2-cart__item-meta'>Qty " + escapeHtml(String(item.qty)) + "</div>" +
                        "</div>" +
                        "<div class='fp2-cart__item-side'>" +
                            "<div class='fp2-cart__item-total'>" + escapeHtml(item.total) + "</div>" +
                            "<button type='button' class='fp2-cart__remove' data-fp2-remove='" + escapeHtml(item.id_cart) + "'>Remove</button>" +
                        "</div>" +
                    "</div>";
            }).join("");

            this.cartBody.innerHTML = html;
            $(this.cartBody).find("[data-fp2-remove]").off("click.fp2remove").on("click.fp2remove", function(){
                fp2.removeFromCart($(this).attr("data-fp2-remove"));
            });
        };

        fp2.refreshCartState = function(openAfter){
            var data = this.getRegulerData();
            data["action"] = "fp2-cart-state";
            $.post("", data, function(res){
                var json = getContent(res);
                if(json == null){
                    return;
                }
                fp2.cartState = json;
                fp2.renderCart();
                if(openAfter){
                    fp2.openCart();
                }
            });
        };

        fp2.addToCart = function(button){
            var $button = $(button);
            var label = $button.text();
            var data = this.getRegulerData();
            data["action"] = "fp2-add-to-cart";
            data["id_cart"] = "fp2-" + Date.now() + "-" + Math.floor(Math.random() * 100000);
            data["id_item"] = $button.data("item-id");
            data["name"] = $button.data("item-name");
            data["price"] = $button.data("variant-price");
            data["qty"] = this.selectedToothCodes.length > 0 ? this.selectedToothCodes.length : 1;
            data["picture"] = $button.data("item-photo");
            data["id_variant"] = $button.data("variant-id");
            data["name_variant"] = $button.data("variant-name");
            data["note"] = JSON.stringify({
                color: this.selectedToothTone,
                teeth: this.selectedToothCodes.slice(0)
            });
            data["modifier"] = [];

            $button.prop("disabled", true).text("Adding...");
            $.post("", data, function(res){
                var json = getContent(res);
                if(json == null){
                    return;
                }
                fp2.cartState = json;
                fp2.renderCart();
                fp2.openCart();
            }).always(function(){
                $button.prop("disabled", false).text(label);
            });
        };

        fp2.removeFromCart = function(idCart){
            var data = this.getRegulerData();
            data["action"] = "fp2-delete-cart";
            data["id"] = idCart;
            $.post("", data, function(res){
                var json = getContent(res);
                if(json == null){
                    return;
                }
                fp2.cartState = json;
                fp2.renderCart();
            });
        };

        fp2.confirmCheckout = function(){
            this.closeCheckout();
            this.openCart();
        };

        document.querySelectorAll("[data-modal-source]").forEach(function(trigger){
            trigger.addEventListener("click", function(){
                fp2.openModal(trigger.getAttribute("data-modal-source"));
            });
        });

        if(fp2.closeButton){
            fp2.closeButton.addEventListener("click", function(){
                fp2.closeModal();
            });
        }

        bindCartButtons();

        if(fp2.modal){
            fp2.modal.addEventListener("click", function(event){
                if(event.target === fp2.modal){
                    fp2.closeModal();
                }
            });
        }

        if(fp2.cart){
            fp2.cart.addEventListener("click", function(event){
                if(event.target === fp2.cart){
                    fp2.closeCart();
                }
            });
        }

        $(document)
            .off("click.fp2checkoutopen", "[data-fp2-cart-checkout]")
            .on("click.fp2checkoutopen", "[data-fp2-cart-checkout]", function(event){
                event.preventDefault();
                fp2.openCheckout();
            });

        $(document)
            .off("click.fp2checkoutclose", "[data-fp2-checkout-close]")
            .on("click.fp2checkoutclose", "[data-fp2-checkout-close]", function(event){
                event.preventDefault();
                fp2.closeCheckout();
            });

        $(document)
            .off("click.fp2paymentmethod", "[data-fp2-payment-method]")
            .on("click.fp2paymentmethod", "[data-fp2-payment-method]", function(event){
                event.preventDefault();
                fp2.selectedPaymentMethod = $(this).attr("data-fp2-payment-method") || "";
                fp2.renderCheckoutSelection();
            });

        $(document)
            .off("click.fp2checkoutconfirm", "[data-fp2-checkout-confirm]")
            .on("click.fp2checkoutconfirm", "[data-fp2-checkout-confirm]", function(event){
                event.preventDefault();
                fp2.confirmCheckout();
            });

        if(fp2.checkout){
            fp2.checkout.addEventListener("click", function(event){
                if(event.target === fp2.checkout){
                    fp2.closeCheckout();
                }
            });
        }

        document.addEventListener("keydown", function(event){
            if(event.key === "Escape"){
                fp2.closeModal();
                fp2.closeCart();
                fp2.closeCheckout();
            }
        });

        var chips = document.querySelectorAll("[data-category-chip]");
        var sections = document.querySelectorAll("[data-category-section]");

        function activateChip(id){
            chips.forEach(function(chip){
                chip.classList.toggle("is-active", chip.getAttribute("data-category-chip") === id);
            });
        }

        if(sections.length > 0 && "IntersectionObserver" in window){
            var observer = new IntersectionObserver(function(entries){
                entries.forEach(function(entry){
                    if(entry.isIntersecting){
                        activateChip(entry.target.getAttribute("data-category-section"));
                    }
                });
            }, {
                rootMargin: "-28% 0px -55% 0px",
                threshold: 0
            });

            sections.forEach(function(section){
                observer.observe(section);
            });
        }

        chips.forEach(function(chip){
            chip.addEventListener("click", function(){
                activateChip(chip.getAttribute("data-category-chip"));
            });
        });

        fp2.renderCart();
        fp2.closeCart();
        window.frontpage2 = fp2;
    });
})(window, jQuery);
